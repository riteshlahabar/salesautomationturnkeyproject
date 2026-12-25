<?php

namespace Tests\Feature\Research;

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Audit\Models\AuditLog;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Models\Business;
use Modules\Research\Actions\MarkResearchFailed;
use Modules\Research\Actions\RequestResearch;
use Modules\Research\Actions\StartResearch;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Filament\Resources\Dossiers\Pages\ListDossiers;
use Modules\Research\Filament\Resources\Dossiers\Pages\ViewResearch;
use Modules\Research\Jobs\ResearchBusiness;
use Modules\Research\Models\ResearchDossier;
use Modules\Shared\Exceptions\ActionRefused;

class ResearchScreenTest extends ResearchTestCase
{
    private function signInWith(Menu ...$menus): User
    {
        $this->actingAs($user = User::factory()->withMenus(...$menus)->create());

        return $user;
    }

    private function researched(): Business
    {
        $business = $this->business();
        $this->answerEverything();
        app(StartResearch::class)->handle($business->id);

        return $business;
    }

    private function failed(Business $business): ResearchDossier
    {
        $dossier = ResearchDossier::create(['business_id' => $business->id, 'version' => 1, 'status' => DossierStatus::Running, 'limitations' => []]);
        app(MarkResearchFailed::class)->handle($dossier->id, new AiLimitReached('The monthly AI limit is reached.'));

        return $dossier->refresh();
    }

    public function test_the_page_shows_the_dossier_and_the_score(): void
    {
        $business = $this->researched();
        $this->signInWith(Menu::Research);

        $page = $this->get("/admin/research/{$business->id}")->assertOk()
            ->assertSeeInOrder(['Completed', 'Version 1', 'Score', 'Opportunities', 'Milk order app', 'Claims', 'Sources'])
            ->assertSee('Verified fact')
            ->assertSee('It supplies milk.')
            ->assertSee('We supply milk to 1,200 homes')
            ->assertSee('uploaded details')
            ->assertSee('<a href="https://asha.in/" target="_blank" rel="noopener noreferrer">', false)
            ->assertSee('Research again');

        foreach (['Technology gap', 'Business potential', 'Buying signals', 'Project value', 'Competitive gap', 'Decision maker', 'Evidence confidence'] as $part) {
            $page->assertSee($part);
        }
    }

    public function test_text_of_websites_and_ai_is_escaped_and_only_web_links_are_links(): void
    {
        $business = $this->researched();
        $dossier = $this->dossier();
        $evil = '<script>alert(1)</script>';
        // Straight into the tables, because the models refuse to change finished research.
        DB::table('research_dossiers')->update(['limitations' => json_encode([$evil]), 'failure_reason' => $evil]);
        DB::table('research_sources')->update(['url' => 'javascript:alert(2)', 'title' => $evil]);
        DB::table('research_claims')->update(['statement' => $evil, 'quote' => $evil, 'downgrade_reason' => $evil]);
        DB::table('technology_opportunities')->update(['title' => $evil, 'description' => $evil, 'rationale' => $evil, 'impact' => $evil]);
        DB::table('opportunity_scores')->update(['explanation' => $evil, 'dimensions' => json_encode(array_map(
            fn (array $part): array => [...$part, 'reason' => $evil], $dossier->score->dimensions,
        ))]);
        Business::query()->update(['business_name' => $evil, 'city_village' => $evil, 'website' => 'javascript:alert(3)']);
        $this->signInWith(Menu::Research, Menu::Businesses);

        foreach (["/admin/research/{$business->id}", '/admin/research', '/admin/businesses'] as $path) {
            $this->get($path)->assertOk()->assertSee($evil)->assertDontSee($evil, false)->assertDontSee('href="javascript:', false);
        }
    }

    public function test_a_failed_one_shows_why_and_is_continued(): void
    {
        $business = $this->business();
        $dossier = $this->failed($business);
        $user = $this->signInWith(Menu::Research);
        Queue::fake();

        Livewire::test(ViewResearch::class, ['business' => $business->id])
            ->assertSee('The monthly AI limit is reached.')
            ->assertActionHidden('research_again')
            ->mountAction('continue')
            ->assertMountedActionModalSee('costs money')
            ->callMountedAction()
            ->assertNotified('The research is in the queue.')
            ->assertActionHidden('continue');

        $this->assertSame(DossierStatus::Running, $dossier->refresh()->status);
        $this->assertDatabaseCount('research_dossiers', 1);
        Queue::assertPushed(ResearchBusiness::class, 1);
        $entry = AuditLog::query()->where('action', 'research_started')->sole();
        $this->assertSame([$user->id, 'Asha Dairy', ['version' => 1]], [$entry->user_id, $entry->record_name, $entry->new_values]);
    }

    public function test_research_again_makes_a_new_version_and_the_page_shows_it(): void
    {
        $business = $this->researched();
        $this->signInWith(Menu::Research);
        Queue::fake();

        Livewire::test(ViewResearch::class, ['business' => $business->id])
            ->assertActionHidden('continue')
            ->mountAction('research_again')
            ->assertMountedActionModalSee('costs money')
            ->callMountedAction()
            ->assertSee('Version 2')
            ->assertActionHidden('research_again');

        $this->assertDatabaseCount('research_dossiers', 2);
        Queue::assertPushed(ResearchBusiness::class, 1);
        Livewire::test(ListDossiers::class)->assertCountTableRecords(1)->assertSee('Running');
    }

    public function test_nothing_is_started_that_was_not_asked_for(): void
    {
        $business = $this->researched();
        Queue::fake();
        $request = app(RequestResearch::class);

        $this->assertRefused('already finished', fn () => $request->handle($business->id, false));
        $request->handle($business->id, true);
        $this->assertRefused('already running', fn () => $request->handle($business->id, true));
        $this->assertRefused('already running', fn () => $request->handle($business->id, false));
        $this->assertRefused('does not exist', fn () => $request->handle(999999, false));

        Queue::assertPushed(ResearchBusiness::class, 1);
        $this->assertSame(1, AuditLog::query()->where('action', 'research_started')->count());
    }

    public function test_a_business_without_research_can_be_started(): void
    {
        $business = $this->business();
        $this->signInWith(Menu::Research);
        Queue::fake();

        Livewire::test(ViewResearch::class, ['business' => $business->id])
            ->assertSee('There is no research for this business yet.')
            ->callAction('continue')
            ->assertSee('Version 1');
    }

    public function test_the_list_sorts_by_score_and_exports(): void
    {
        $scored = $this->researched();
        $failed = $this->failed($this->business(['business_name' => 'Tea', 'mobile' => '9000000002', 'email' => null, 'website' => null]));
        $this->signInWith(Menu::Research);
        $first = ResearchDossier::query()->firstWhere('business_id', $scored->id);

        foreach (['asc', 'desc'] as $direction) {
            Livewire::test(ListDossiers::class)
                ->sortTable('score.total', $direction)
                ->assertCanSeeTableRecords([$first, $failed], inOrder: true);
        }

        Livewire::test(ListDossiers::class)->searchTable('Tea')->assertCountTableRecords(1)->callAction('export_csv')->assertFileDownloaded();
        Livewire::test(ListDossiers::class)->filterTable('status', 'failed')->assertCountTableRecords(1);
    }

    public function test_research_needs_its_own_menu(): void
    {
        $business = $this->researched();
        $this->signInWith(Menu::Businesses);

        $this->get('/admin/research')->assertForbidden();
        $this->get("/admin/research/{$business->id}")->assertForbidden();
        $this->get('/admin/research/999999')->assertForbidden();
        $this->get('/admin/businesses')->assertOk()->assertDontSee("/admin/research/{$business->id}");

        $user = $this->signInWith(Menu::Research, Menu::Businesses);
        Livewire::test(ListBusinesses::class)->assertSee("/admin/research/{$business->id}");
        Queue::fake();
        $page = Livewire::test(ViewResearch::class, ['business' => $business->id])->mountAction('research_again');
        $user->role->update(['menus' => [Menu::Businesses->value]]);
        $page->call('callMountedAction')->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_a_researched_business_cannot_be_deleted_from_the_list(): void
    {
        $business = $this->researched();
        $this->signInWith(Menu::Businesses);

        Livewire::test(ListBusinesses::class)
            ->callAction(TestAction::make('delete')->table($business))
            ->assertNotified('This business is in use, so it cannot be deleted. Switch it off instead.');

        $this->assertModelExists($business);
    }

    public function test_an_unknown_business_is_not_found(): void
    {
        $this->signInWith(Menu::Research);

        foreach (['999999', 'abc', '99999999999999999999'] as $id) {
            $this->get("/admin/research/{$id}")->assertNotFound();
        }
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('It was not refused.');
        } catch (ActionRefused $refused) {
            $this->assertStringContainsString($message, $refused->getMessage());
        }
    }
}
