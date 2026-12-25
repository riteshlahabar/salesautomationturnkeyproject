<?php

namespace Tests\Feature\Proposal;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Demo\Actions\StartDemo;
use Modules\IntentScore\Jobs\SendProposal;
use Modules\Leads\Models\Business;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Filament\Resources\Proposals\Pages\EditProposalTexts;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ListProposals;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ViewProposal;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Shared\Support\Money;
use Tests\Feature\Demo\DemoContent;

class ProposalScreensTest extends ProposalTestCase
{
    public function test_the_page_shows_everything_that_will_be_sent(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);

        $this->get("/admin/proposals/{$version->proposal_id}")->assertOk()
            ->assertSeeInOrder(['Waiting for approval', 'Checks', 'Passed', 'What the portal gets', 'What it is based on', 'Demo in the proposal', 'Versions'])
            ->assertSee(Money::format($version->essentials_price_paise))
            ->assertSee(Money::format($version->plus_price_paise))
            ->assertSee($version->fields['personalized_message'])
            ->assertSee('Orders for 1,200 homes are written in a book.')
            ->assertSee('src="'.route('proposals.demo', $version).'"', false)
            ->assertSee('Approve and send')
            ->assertDontSee('Failed');
    }

    public function test_the_demo_is_shown_shut_off_and_only_with_the_menu(): void
    {
        $address = route('proposals.demo', $this->written());
        $this->get($address)->assertRedirect('/admin/login');

        $this->signInWith(Menu::Demos);
        $this->get($address)->assertForbidden();

        $this->signInWith(Menu::Proposals);
        $response = $this->get($address)->assertOk();
        $this->assertStringEndsWith('sandbox allow-scripts', $response->headers->get('Content-Security-Policy'));
        $this->get('/proposal-demos/999999')->assertNotFound();
        $this->get('/proposal-demos/99999999999999999999')->assertNotFound();
    }

    public function test_approving_on_the_page_shows_the_link_to_copy(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);
        $this->portalAnswers();

        Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])
            ->assertActionHidden('send_again')
            ->assertActionHidden('new_version')
            ->mountAction('approve')
            ->assertMountedActionModalSee(Money::format($version->essentials_price_paise))
            ->callMountedAction()
            ->assertNotified('Approved. The proposal is being sent to the portal.')
            ->assertSee('Sent')
            ->assertSeeHtml('value="'.self::LINK.'"')
            ->assertSee('Copy link')
            ->assertDontSeeHtml('href="'.self::LINK.'"')
            ->assertActionHidden('approve')
            ->assertActionHidden('send_back');
    }

    public function test_a_page_with_an_old_version_cannot_approve_the_new_one(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);
        Queue::fake();
        $page = Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])->mountAction('approve');

        $this->overridePrice(300_000);
        $page->callMountedAction();

        $this->assertSame(VersionStatus::Waiting, $version->refresh()->status);
        $this->assertSame(VersionStatus::Waiting, $this->newest()->status);
        Queue::assertNotPushed(SendProposal::class);
        $page->assertSee('This is not the newest version.')->assertActionHidden('approve');
        $this->get("/admin/proposals/{$version->proposal_id}/versions/1")->assertOk()->assertSee('Replaced')->assertSee('Open version 2');
        $this->get("/admin/proposals/{$version->proposal_id}/versions/9")->assertNotFound();
    }

    public function test_the_approver_sees_the_demo_version_and_that_a_newer_one_was_blocked(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);
        $this->get("/admin/proposals/{$version->proposal_id}")->assertSee('Demo version 1')->assertDontSee('was blocked');

        config(['demo.max_repairs' => 0]);
        $this->ai->willAnswer('demo', [...DemoContent::answer(), 'welcome' => 'The price is good.']);
        app(StartDemo::class)->handle($version->solution_id, newRound: true);

        $warning = 'A newer demo, version 2, was blocked by its test. This proposal uses the older demo version 1.';
        Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])
            ->assertSee($warning)
            ->mountAction('approve')
            ->assertMountedActionModalSee(['and demo version 1', $warning]);
        $this->assertSame(1, $this->newest()->version);
    }

    public function test_sending_back_with_a_reason(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);

        Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])
            ->callAction('send_back', ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required'])
            ->setActionData(['reason' => 'The tone is wrong.'])
            ->callMountedAction()
            ->assertSee('The tone is wrong.')
            ->assertActionHidden('approve')
            ->assertActionVisible('edit_texts');
    }

    public function test_failures_are_shown_and_repeated(): void
    {
        $this->ai->willAnswer('proposal', new AiLimitReached('The monthly AI limit is reached.'));
        $this->makeDemo($this->solutionWithExtra());
        $this->signInWith(Menu::Proposals);
        $id = $this->newest()->proposal_id;

        $page = Livewire::test(ViewProposal::class, ['record' => $id])
            ->assertSee('The monthly AI limit is reached.')
            ->assertActionHidden('approve')
            ->assertActionHidden('edit_texts');
        $this->get("/admin/proposals/{$id}/edit")->assertNotFound();
        $this->ai->willAnswer('proposal', $this->texts());
        $page->mountAction('new_version')->assertMountedActionModalSee('costs money')->callMountedAction();
        $this->assertSame(VersionStatus::Waiting, $this->newest()->status);

        config(['intentscore.token' => null]);
        Livewire::test(ViewProposal::class, ['record' => $id])->callAction('approve')->assertSee('Why sending failed')->assertActionVisible('send_again');
        config(['intentscore.token' => 'secret-test-token']);
        $this->portalAnswers();
        Livewire::test(ViewProposal::class, ['record' => $id])->callAction('send_again')->assertSeeHtml(self::LINK);
    }

    public function test_editing_the_texts_makes_a_new_version(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);

        $page = Livewire::test(EditProposalTexts::class, ['record' => $version->proposal_id])
            ->assertSchemaStateSet(['solution' => $version->content['solution']])
            ->fillForm(['solution' => ''])
            ->call('save')
            ->assertHasFormErrors(['solution' => 'required'])
            ->fillForm(['solution' => 'It fits you.'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect("/admin/proposals/{$version->proposal_id}");

        $new = $this->newest();
        $this->assertSame([2, 'It fits you.', $version->content['statements'], $version->content['benefits']], [$new->version, $new->content['solution'], $new->content['statements'], $new->content['benefits']]);
        $page->call('save')->assertNotified('There is a newer version of this proposal. Look at it first.');
        $this->assertSame(2, ProposalVersion::count());
    }

    public function test_a_basis_that_is_not_in_the_list_is_refused(): void
    {
        $version = $this->written();
        $this->signInWith(Menu::Proposals);

        Livewire::test(EditProposalTexts::class, ['record' => $version->proposal_id])
            ->fillForm(['statements' => [$this->statement('understanding', 'You won a prize.', ['C999999'])]])
            ->call('save')
            ->assertHasFormErrors();
        $this->assertSame(1, ProposalVersion::count());
    }

    public function test_the_list_sorts_filters_searches_and_exports(): void
    {
        $first = $this->written()->proposal;
        $this->business = Business::create(['business_name' => 'Tea House', 'mobile' => '9000000002', 'city_village' => 'Nagpur']);
        $this->dossier = $this->newDossier();
        $this->ai->willAnswer('proposal', new AiLimitReached('Limit.'));
        $solution = $this->solutionWithExtra();
        $solution = $solution->newQuery()->where('business_id', $this->business->id)->sole();
        $this->makeDemo($solution);
        $second = Proposal::query()->where('business_id', $this->business->id)->sole();
        $this->signInWith(Menu::Proposals);

        $list = fn () => Livewire::test(ListProposals::class);
        $list()->assertCanSeeTableRecords([$first, $second])->assertSee('Waiting for approval')->assertSee('Writing failed');
        $list()->searchTable('Tea')->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$first]);
        $list()->filterTable('status', 'waiting')->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second]);

        foreach (['business.business_name', 'business.city_village', 'latestVersion.version', 'latestVersion.essentials_price_paise', 'newest_version_at'] as $column) {
            $list()->sortTable($column)->assertCountTableRecords(2);
        }

        $list()->sortTable('business.business_name', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true);
        $list()->callAction('export_csv')->assertFileDownloaded();
    }

    public function test_texts_of_the_ai_are_escaped(): void
    {
        $version = $this->written();
        $evil = '<script>alert(1)</script>';
        $this->business->update(['business_name' => $evil]);
        // Straight into the table, because the model refuses to change a written version.
        DB::table('proposal_versions')->where('id', $version->id)->update([
            'details' => json_encode([...$version->details, 'business_name' => $evil]),
            'fields' => json_encode([...$version->fields, 'personalized_message' => $evil, 'opportunity' => $evil]),
            'sent_back_reason' => $evil,
            'failure_reason' => $evil,
        ]);
        $this->signInWith(Menu::Proposals);

        foreach (['', "/{$version->proposal_id}", "/{$version->proposal_id}/edit"] as $path) {
            $this->get("/admin/proposals{$path}")->assertOk()->assertSee($evil)->assertDontSee($evil, false);
        }
    }

    public function test_every_page_and_button_needs_the_menu(): void
    {
        $version = $this->written();
        $id = $version->proposal_id;
        $this->signInWith(Menu::Businesses);

        foreach (['', "/{$id}", "/{$id}/edit", "/{$id}/versions/1", '/999999'] as $path) {
            $this->get("/admin/proposals{$path}")->assertForbidden();
        }

        Queue::fake();

        foreach (['approve' => [], 'send_back' => ['reason' => 'No']] as $action => $data) {
            $user = $this->signInWith(Menu::Proposals, Menu::Businesses);
            $page = Livewire::test(ViewProposal::class, ['record' => $id])->mountAction($action);
            $data === [] ?: $page->setActionData($data);
            $user->role->update(['menus' => [Menu::Businesses->value]]);
            $page->call('callMountedAction')->assertForbidden();
        }

        $user = $this->signInWith(Menu::Proposals);
        $edit = Livewire::test(EditProposalTexts::class, ['record' => $id])->fillForm(['solution' => 'Changed.']);
        $user->role->update(['menus' => [Menu::Businesses->value]]);
        $edit->call('save')->assertForbidden();

        $this->assertSame([1, VersionStatus::Waiting], [ProposalVersion::count(), $version->refresh()->status]);
        Queue::assertNothingPushed();
        $this->assertFalse(User::factory()->superAdministrator()->create()->can('delete', $version->proposal));
    }
}
