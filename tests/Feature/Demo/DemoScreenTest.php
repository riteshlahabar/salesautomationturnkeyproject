<?php

namespace Tests\Feature\Demo;

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Audit\Models\AuditLog;
use Modules\Demo\Actions\RequestDemo;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Filament\Resources\Demos\Pages\ListDemos;
use Modules\Demo\Filament\Resources\Demos\Pages\ViewDemo;
use Modules\Demo\Jobs\BuildDemo;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Models\Business;
use Modules\Research\Models\ResearchDossier;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Models\Solution;

class DemoScreenTest extends DemoTestCase
{
    private function ready(): Demo
    {
        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();

        return $this->demo();
    }

    private function blocked(): Demo
    {
        config(['demo.max_repairs' => 0]);
        $broken = DemoContent::answer();
        $broken['screens'][1]['intro'] = 'Only ₹500, due on 2026-12-26.';
        $this->ai->willAnswer('demo', $broken);
        $this->solutionIsReady();

        return $this->demo();
    }

    private function failed(): Demo
    {
        $this->ai->willAnswer('demo', new AiLimitReached('The monthly AI limit is reached.'));
        $this->solutionIsReady();

        return $this->demo();
    }

    /** Another demo with a solution of its own. */
    private function other(string $name = 'Tea House', DemoStatus $status = DemoStatus::Running): Demo
    {
        $business = Business::factory()->create(['business_name' => $name]);
        $dossier = ResearchDossier::create(['business_id' => $business->id, 'version' => 1, 'status' => 'completed', 'limitations' => []]);
        $solution = Solution::create(['business_id' => $business->id, 'dossier_id' => $dossier->id, 'version' => 1, 'status' => 'ready', 'title' => 'Table booking']);

        return Demo::create(['solution_id' => $solution->id, 'business_id' => $business->id, 'status' => $status, 'round' => 1]);
    }

    public function test_the_page_shows_status_versions_findings_and_the_shut_off_preview(): void
    {
        $demo = $this->blocked();
        $version = DemoVersion::query()->sole();
        $this->signInWithMenus(Menu::Demos);

        $page = $this->get("/admin/demos/{$demo->id}")->assertOk()
            ->assertSeeInOrder(['Asha Dairy', 'Make a new demo', 'Blocked', 'Why it is blocked', 'Preview of version 1', 'Versions and tests', 'First answer', 'Not passed', '1 critical, 1 warning'])
            ->assertSeeInOrder(['Critical', 'Screen Orders:', 'The text has money: "₹".'])
            ->assertSee('is not written as dd/mm/yyyy.');

        preg_match('/<iframe.*?>/s', $page->getContent(), $frame);
        $this->assertStringContainsString('src="'.route('demos.preview', $version).'"', $frame[0]);
        $this->assertStringContainsString('sandbox="allow-scripts"', $frame[0]);
        foreach (['Desktop', 'Tablet', 'Phone', 'Open in a new tab'] as $words) {
            $page->assertSee($words);
        }
    }

    public function test_text_of_the_ai_is_escaped(): void
    {
        $demo = $this->blocked();
        $evil = '<script>alert(1)</script>';
        $version = DemoVersion::query()->sole();
        $content = $version->content;
        $content['screens']['S2']['menu'] = $evil;
        // Straight into the tables, because the models refuse to change a version.
        DB::table('demo_versions')->update(['content' => json_encode($content)]);
        DB::table('demo_tests')->update(['findings' => json_encode([['severity' => 'critical', 'check' => 'x', 'message' => $evil, 'part' => 'S2']])]);
        $this->business->update(['business_name' => $evil]);
        $this->signInWithMenus(Menu::Demos);

        foreach (["/admin/demos/{$demo->id}", '/admin/demos'] as $path) {
            $this->get($path)->assertOk()->assertSee($evil)->assertDontSee($evil, false);
        }
    }

    public function test_a_blocked_demo_is_made_again_and_older_versions_can_still_be_seen(): void
    {
        $demo = $this->blocked();
        $user = $this->signInWithMenus(Menu::Demos);
        $this->ai->willAnswer('demo', DemoContent::answer());

        Livewire::test(ViewDemo::class, ['demo' => $demo->id])
            ->assertActionHidden('continue')
            ->mountAction('new_demo')
            ->assertMountedActionModalSee('costs money')
            ->callMountedAction()
            ->assertNotified('The demo is in the queue.')
            ->assertSeeInOrder(['Ready', 'Preview of version 2', 'Round 2', 'No defects found.', 'Round 1'])
            ->call('preview', 1)->assertSee('Preview of version 1')
            ->call('preview', 99)->assertSee('Preview of version 2');

        $entry = AuditLog::query()->where('action', 'demo_started')->sole();
        $this->assertSame([$user->id, 'Asha Dairy', 2], [$entry->user_id, $entry->record_name, $entry->new_values['round']]);
    }

    public function test_a_failed_one_shows_why_and_is_continued_once(): void
    {
        $demo = $this->failed();
        $this->signInWithMenus(Menu::Demos);
        Queue::fake();

        Livewire::test(ViewDemo::class, ['demo' => $demo->id])
            ->assertSee('The monthly AI limit is reached.')
            ->assertSee('There is no version yet.')
            ->assertActionHidden('new_demo')
            ->mountAction('continue')
            ->assertMountedActionModalSee('costs money')
            ->callMountedAction()
            ->assertActionHidden('continue')
            ->assertActionHidden('new_demo');

        $this->assertSame([DemoStatus::Running, 1, null], [$demo->refresh()->status, $demo->round, $demo->failure_reason]);
        $this->assertRefused('already being made', $demo, false);
        $this->assertSame(1, AuditLog::query()->where('action', 'demo_started')->count());
        Queue::assertPushedTimes(BuildDemo::class, 1);
    }

    public function test_nothing_is_started_that_was_not_asked_for(): void
    {
        $demo = $this->ready();
        Queue::fake();

        $this->assertRefused('already finished', $demo, false);
        $this->app->make(RequestDemo::class)->handle($demo->id, true);
        $this->assertRefused('already being made', $demo, true);
        $demo->update(['status' => DemoStatus::Failed]);
        $this->assertRefused('Continue it instead', $demo, true);
        $this->assertThrows(fn () => $this->app->make(RequestDemo::class)->handle(999999, true), ActionRefused::class, 'does not exist');

        $this->assertSame(2, $demo->refresh()->round);
        $this->assertSame(1, AuditLog::query()->where('action', 'demo_started')->count());
        Queue::assertPushedTimes(BuildDemo::class, 1);
    }

    public function test_the_list_searches_filters_sorts_and_exports(): void
    {
        $tested = $this->blocked();
        $new = $this->other();
        $this->signInWithMenus(Menu::Demos);

        foreach (['latestVersion.version', 'latestVersion.latestTest.critical_count', 'latestVersion.latestTest.warning_count'] as $column) {
            foreach (['asc', 'desc'] as $direction) {
                Livewire::test(ListDemos::class)->sortTable($column, $direction)->assertCanSeeTableRecords([$tested, $new], inOrder: true);
            }
        }

        Livewire::test(ListDemos::class)->sortTable('solution.title')->assertCountTableRecords(2)
            ->assertTableColumnStateSet('latestVersion.latestTest.critical_count', 1, $tested)
            ->assertTableColumnStateSet('latestVersion.latestTest.warning_count', 1, $tested);
        Livewire::test(ListDemos::class)->searchTable('table book')->assertCanSeeTableRecords([$new])->assertCountTableRecords(1);
        Livewire::test(ListDemos::class)->searchTable('asha')->assertCountTableRecords(1)->callAction('export_csv')->assertFileDownloaded();
        Livewire::test(ListDemos::class)->filterTable('status', 'blocked')->assertCanSeeTableRecords([$tested])->assertCountTableRecords(1);
    }

    public function test_the_newest_version_counts_in_the_list(): void
    {
        $demo = $this->blocked();
        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->app->make(RequestDemo::class)->handle($demo->id, true);
        $worse = $this->other('Tea House', DemoStatus::Blocked);
        $worse->versions()->create(['version' => 1, 'round' => 1, 'repair_attempt' => 0, 'content' => [], 'is_publishable' => false])
            ->tests()->create(['checker_version' => 'x', 'critical_count' => 1, 'warning_count' => 0, 'findings' => [], 'is_publishable' => false]);
        $this->signInWithMenus(Menu::Demos);

        Livewire::test(ListDemos::class)
            ->assertTableColumnStateSet('latestVersion.version', 2, $demo)
            ->assertTableColumnStateSet('latestVersion.latestTest.critical_count', 0, $demo)
            ->sortTable('latestVersion.latestTest.critical_count', 'desc')
            ->assertCanSeeTableRecords([$worse, $demo], inOrder: true);
    }

    public function test_demos_need_their_own_menu(): void
    {
        $demo = $this->ready();
        $this->signInWithMenus(Menu::Businesses);

        foreach (['/admin/demos', "/admin/demos/{$demo->id}", '/admin/demos/999999'] as $path) {
            $this->get($path)->assertForbidden();
        }
        Livewire::test(ListBusinesses::class)->assertActionHidden(TestAction::make('demo')->table($this->business));

        $user = $this->signInWithMenus(Menu::Demos);
        Queue::fake();
        $page = Livewire::test(ViewDemo::class, ['demo' => $demo->id])->mountAction('new_demo');
        $user->role->update(['menus' => [Menu::Businesses->value]]);
        $page->call('callMountedAction')->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_the_button_on_a_business_opens_its_newest_demo(): void
    {
        $demo = $this->ready();
        $newer = Demo::create(['solution_id' => 8, 'business_id' => $this->business->id, 'status' => DemoStatus::Running, 'round' => 1]);
        $without = Business::factory()->create();
        $this->signInWithMenus(Menu::Businesses, Menu::Demos);

        Livewire::test(ListBusinesses::class)
            ->callAction(TestAction::make('demo')->table($without))
            ->assertNotified('This business has no demo yet.')
            ->assertNoRedirect()
            ->callAction(TestAction::make('demo')->table($this->business))
            ->assertRedirect("/admin/demos/{$newer->id}");
        $this->assertNotSame($demo->id, $newer->id);
    }

    public function test_an_unknown_demo_is_not_found(): void
    {
        $this->signInWithMenus(Menu::Demos);

        foreach (['999999', 'abc', '99999999999999999999', (string) Str::uuid()] as $id) {
            $this->get("/admin/demos/{$id}")->assertNotFound();
        }
    }

    private function assertRefused(string $message, Demo $demo, bool $newRound): void
    {
        $this->assertThrows(fn () => $this->app->make(RequestDemo::class)->handle($demo->id, $newRound), ActionRefused::class, $message);
    }
}
