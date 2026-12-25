<?php

namespace Tests\Feature\Proposal;

use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Audit\Models\AuditLog;
use Modules\Proposal\Actions\ApproveProposal;
use Modules\Proposal\Actions\RecordResult;
use Modules\Proposal\Data\ResultInput;
use Modules\Proposal\Enums\LostReason;
use Modules\Proposal\Enums\ProposalOutcome;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ViewProposal;
use Modules\Proposal\Models\ProposalResult;
use Modules\Proposal\Models\ProposalVersion;

class ProposalResultTest extends ProposalTestCase
{
    private function sent(): ProposalVersion
    {
        $version = $this->written();
        $this->portalAnswers();
        app(ApproveProposal::class)->handle($this->signInWith(Menu::Proposals), $version->id);

        return $version->refresh();
    }

    public function test_a_won_proposal_is_recorded_on_its_page_and_the_versions_stay(): void
    {
        $version = $this->sent();
        $before = $version->getAttributes();

        Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])
            ->assertActionHasLabel('record_result', 'Record won or lost')
            ->callAction('record_result', ['outcome' => 'won', 'deal_value' => '1,80,000', 'advance' => '50000.50'])
            ->assertHasNoActionErrors()
            ->assertNotified('The result was saved.')
            ->assertActionHasLabel('record_result', 'Correct the result')
            ->assertSee(['Won', '₹1,80,000', '₹50,000.50']);

        $result = ProposalResult::sole();
        $this->assertSame([ProposalOutcome::Won, 18_000_000, 5_000_050, null, null], array_values($result->only(['outcome', 'deal_value_paise', 'advance_paise', 'lost_reason', 'note'])));
        $this->assertSame([$version->proposal_id, auth()->id()], [$result->proposal_id, $result->recorded_by]);
        $this->assertSame($before, $version->fresh()->getAttributes());
    }

    public function test_a_correction_keeps_its_day_and_the_audit_log_has_the_user_and_both_values(): void
    {
        $version = $this->sent();
        $this->travelTo('2026-12-20 05:00:00');
        $page = Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])
            ->callAction('record_result', ['outcome' => 'won', 'deal_value' => '180000', 'advance' => ''])
            ->assertHasNoActionErrors();

        $this->travelTo('2026-12-22 05:00:00');
        $user = $this->signInWith(Menu::Proposals);
        $page->mountAction('record_result')
            ->assertActionDataSet(['outcome' => ProposalOutcome::Won, 'deal_value' => '180000', 'advance' => null])
            ->setActionData(['advance' => '20000'])
            ->callMountedAction()
            ->assertHasNoActionErrors();
        $this->assertSame('2026-12-20 05:00:00', ProposalResult::sole()->decided_at->toDateTimeString());

        $page->callAction('record_result', ['outcome' => 'lost', 'lost_reason' => 'competitor', 'note' => 'A cousin <b>builds</b> it.'])
            ->assertHasNoActionErrors()
            ->assertSee(['Lost', 'Chose a competitor', 'A cousin <b>builds</b> it.'])
            ->assertDontSee('<b>builds</b>', false);

        $result = ProposalResult::sole();
        $this->assertSame([null, null, '2026-12-22 05:00:00'], [$result->deal_value_paise, $result->advance_paise, $result->decided_at->toDateTimeString()]);

        $log = AuditLog::query()->where('action', 'result_recorded')->orderBy('id')->get();
        $won = ['outcome' => 'Won', 'deal_value_paise' => 18_000_000, 'advance_paise' => 0];
        $lost = ['outcome' => 'Lost', 'lost_reason' => 'Chose a competitor', 'note' => 'A cousin <b>builds</b> it.'];
        $this->assertCount(3, $log);
        $this->assertNull($log[0]->old_values);
        $this->assertEquals($won, $log[0]->new_values);
        $this->assertEquals([$won, [...$won, 'advance_paise' => 2_000_000]], [$log[1]->old_values, $log[1]->new_values]);
        $this->assertEquals($lost, $log[2]->new_values);
        $this->assertSame([$user->id, 'Asha Dairy'], [$log[2]->user_id, $log[2]->record_name]);
    }

    public function test_saving_the_same_result_again_changes_nothing(): void
    {
        $version = $this->sent();
        $record = fn () => app(RecordResult::class)->handle(auth()->user(), $version->proposal_id, ResultInput::lost(LostReason::NotNow, ' '));
        $record();
        $record();

        $this->assertSame(1, AuditLog::query()->where('action', 'result_recorded')->count());
        $this->assertNull(ProposalResult::sole()->note);
    }

    public function test_wrong_values_get_a_message_under_their_field(): void
    {
        $page = Livewire::test(ViewProposal::class, ['record' => $this->sent()->proposal_id]);

        foreach ([
            [[], ['outcome' => 'Choose won or lost.']],
            [['outcome' => 'won'], ['deal_value' => 'Write the agreed amount in rupees.']],
            [['outcome' => 'won', 'deal_value' => '0'], ['deal_value' => 'more than zero']],
            [['outcome' => 'won', 'deal_value' => '100', 'advance' => '-5'], ['advance' => 'must be an amount in rupees']],
            [['outcome' => 'won', 'deal_value' => '100', 'advance' => '100.01'], ['advance' => 'The advance cannot be more than the deal value.']],
            [['outcome' => 'lost'], ['lost_reason' => 'Choose the reason.']],
            [['outcome' => 'lost', 'lost_reason' => 'made_up'], ['lost_reason' => 'invalid']],
            [['outcome' => 'lost', 'lost_reason' => 'other'], ['note' => 'Write what the other reason is.']],
        ] as [$data, $errors]) {
            $page->callAction('record_result', $data)->assertHasActionErrors(array_keys($errors));
            $this->assertStringContainsString(current($errors), $page->errors()->first());
            $page->unmountAction();
        }

        $this->assertSame(0, ProposalResult::query()->count());
    }

    public function test_the_action_itself_refuses_wrong_money(): void
    {
        foreach ([[0, 0], [100, 101], [100, -1], [PHP_INT_MAX, 0]] as [$deal, $advance]) {
            try {
                ResultInput::won($deal, $advance);
                $this->fail('It was not refused.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(100, ResultInput::won(100, 100)->advancePaise);
    }

    public function test_a_proposal_that_was_not_sent_has_no_result(): void
    {
        $version = $this->written();
        $user = $this->signInWith(Menu::Proposals);

        Livewire::test(ViewProposal::class, ['record' => $version->proposal_id])->assertActionHidden('record_result');
        $this->assertRefused('was not sent yet', fn () => app(RecordResult::class)->handle($user, $version->proposal_id, ResultInput::won(100, 0)));
    }

    public function test_it_needs_the_proposals_menu(): void
    {
        $version = $this->sent();
        $page = Livewire::test(ViewProposal::class, ['record' => $version->proposal_id]);
        $other = $this->signInWith(Menu::Dashboard, Menu::Solutions);

        $page->call('mountAction', 'record_result')->assertForbidden();
        $this->assertRefused('not allowed', fn () => app(RecordResult::class)->handle($other, $version->proposal_id, ResultInput::won(100, 0)));
        $this->assertSame(0, ProposalResult::query()->count());
    }
}
