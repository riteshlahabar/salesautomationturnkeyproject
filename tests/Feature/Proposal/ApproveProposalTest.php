<?php

namespace Tests\Feature\Proposal;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Dashboard\Services\CurrentWork;
use Modules\IntentScore\Contracts\ProposalSource;
use Modules\IntentScore\Exceptions\ProposalRefused;
use Modules\IntentScore\Jobs\SendProposal;
use Modules\IntentScore\Models\SentProposal;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Proposal\Actions\ApproveProposal;
use Modules\Proposal\Actions\EditProposal;
use Modules\Proposal\Actions\SendAgain;
use Modules\Proposal\Actions\SendBackProposal;
use Modules\Proposal\Enums\ProposalState;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\ProposalStates;

class ApproveProposalTest extends ProposalTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->signInWith(Menu::Proposals);
    }

    private function approve(ProposalVersion $version): ProposalVersion
    {
        return app(ApproveProposal::class)->handle($this->user, $version->id);
    }

    private function assertState(ProposalState $state, ProposalVersion $version): void
    {
        $this->assertSame($state, app(ProposalStates::class)->of($version->fresh()));
    }

    private function assertNotSendable(string $message, ProposalVersion $version): void
    {
        try {
            app(ProposalSource::class)->toPublish($version->proposal_id, $version->version);
            $this->fail('It can be sent.');
        } catch (ProposalRefused $refused) {
            $this->assertStringContainsString($message, $refused->getMessage());
        }
    }

    public function test_only_after_the_approval_the_portal_gets_exactly_what_was_shown(): void
    {
        $this->business->update(['contact_person' => 'Asha Patil', 'pincode' => '411001', 'business_type' => 'Dairy']);
        $version = $this->written();
        $this->portalAnswers();
        Http::assertNothingSent();
        $this->assertNotSendable('is not approved', $version);
        $this->assertState(ProposalState::WaitingForApproval, $version);

        $this->approve($version);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data() == [
            'external_id' => "proposal-{$version->proposal_id}",
            'business_name' => 'Asha Dairy',
            'essentials_price' => intdiv($version->essentials_price_paise, 100),
            'plus_price' => intdiv($version->plus_price_paise, 100),
            'html_page' => Storage::disk('local')->get($version->demoVersion->file_path),
            'contact_name' => 'Asha Patil', 'phone' => '9000000001', 'city' => 'Pune', 'pincode' => '411001', 'industry' => 'Dairy',
            ...$version->fields,
        ]);

        $version->refresh();
        $this->assertSame([VersionStatus::Approved, $this->user->id], [$version->status, $version->decided_by]);
        $this->assertSame(self::LINK, SentProposal::sole()->url);
        $this->assertState(ProposalState::Sent, $version);
        $this->assertSame(['approved', 'sending_started'], array_column($this->audit(), 0));
        $this->assertRefused('not waiting for approval', fn () => $this->approve($version));
        Http::assertSentCount(1);
    }

    public function test_the_dashboard_counts_a_proposal_until_it_is_approved(): void
    {
        $version = $this->written();
        $this->portalAnswers();
        $waiting = fn (): int => collect(app(CurrentWork::class)->now()->waiting)->firstWhere('label', 'Proposals waiting for approval')->number;

        $this->assertSame(1, $waiting());

        $this->approve($version);

        $this->assertSame(0, $waiting());
    }

    public function test_the_business_goes_forward_with_its_proposal(): void
    {
        $version = $this->written();

        $this->assertSame(BusinessStatus::ProposalReady, $version->proposal->business->fresh()->status);

        $this->portalAnswers();
        $this->approve($version);

        $this->assertSame(BusinessStatus::ProposalSent, $version->proposal->business->fresh()->status);
    }

    public function test_a_failed_check_stops_the_approval_and_says_why(): void
    {
        $this->written();
        $version = app(EditProposal::class)->handle($this->newest()->id, $this->texts(['solution' => 'All is in one database.']));
        Queue::fake();

        $this->assertRefused('A client must not read this: "All is in one database."', fn () => $this->approve($version));

        $this->assertSame(VersionStatus::Waiting, $version->refresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_an_old_version_is_not_approved_after_a_new_price(): void
    {
        $version = $this->written();
        Queue::fake();
        $this->overridePrice(300_000);

        $this->assertRefused('There is a newer version', fn () => $this->approve($version));
        $this->assertState(ProposalState::Replaced, $version);
        $this->assertRefused('There is a newer version', fn () => app(SendBackProposal::class)->handle($this->user, $version->id, 'No'));
        $this->assertRefused('There is a newer version', fn () => app(EditProposal::class)->handle($version->id, $this->texts()));
    }

    public function test_a_version_is_out_of_date_while_the_next_one_cannot_be_made(): void
    {
        $version = $this->written();
        $this->dossier = $this->newDossier(version: 2);
        $this->solutionWithExtra();
        Queue::fake();

        $this->assertState(ProposalState::OutOfDate, $version);
        $this->assertRefused('The solution has changed and has no demo yet', fn () => $this->approve($version));
        $this->assertRefused('out of date', fn () => app(EditProposal::class)->handle($version->id, $this->texts(['solution' => 'New.'])));
        Queue::assertNothingPushed();
    }

    public function test_an_approved_version_that_is_still_waiting_to_be_sent_is_stopped_by_a_new_price(): void
    {
        $version = $this->written();
        Queue::fake([SendProposal::class]);
        $this->approve($version);
        Queue::assertPushed(fn (SendProposal $job): bool => [$job->proposalId, $job->version] === [$version->proposal_id, 1]);
        $this->assertState(ProposalState::Sending, $version);
        app(ProposalSource::class)->toPublish($version->proposal_id, 1);

        $this->overridePrice(300_000);

        $this->assertNotSendable('There is a newer version', $version);
        $this->assertNotSendable('is not approved', $this->newest());
    }

    public function test_what_was_sent_stays_and_the_next_version_needs_its_own_approval(): void
    {
        $version = $this->written();
        $this->portalAnswers();
        $this->approve($version);
        $sent = $version->fresh()->getAttributes();

        $this->overridePrice(300_000);

        Http::assertSentCount(1);
        $this->assertSame($sent, $version->fresh()->getAttributes());
        $this->assertState(ProposalState::Sent, $version);
        $this->assertState(ProposalState::WaitingForApproval, $this->newest());

        $this->approve($this->newest());
        Http::assertSentCount(2);
        $this->assertSame([1, 2], SentProposal::sole()->versions()->orderBy('version')->pluck('version')->all());
    }

    public function test_sending_back_needs_a_reason_and_new_texts_a_new_approval(): void
    {
        $version = $this->written();
        $send = fn (string $reason) => app(SendBackProposal::class)->handle($this->user, $version->id, $reason);
        $this->assertThrows(fn () => $send('  '), ValidationException::class);
        $this->assertThrows(fn () => $send(str_repeat('a', 501)), ValidationException::class);

        $send(' Too long ');
        $this->assertSame([VersionStatus::SentBack, 'Too long'], [$version->refresh()->status, $version->sent_back_reason]);
        $this->assertRefused('not waiting for approval', fn () => $this->approve($version));
        $this->assertRefused('Nothing was changed.', fn () => app(EditProposal::class)->handle($version->id, $this->texts()));

        $next = app(EditProposal::class)->handle($version->id, $this->texts(['solution' => 'It fits you.']));

        $this->assertSame([2, VersionStatus::Waiting], [$next->version, $next->status]);
        $this->assertEquals([
            ['sent_back', ['version' => 1, 'reason' => 'Too long']],
            ['updated', ['version' => 2, 'solution' => 'It fits you.']],
        ], $this->audit());
        $this->assertCount(1, $this->ai->requestsFor('proposal'));
    }

    public function test_a_failed_sending_is_shown_and_can_be_done_again(): void
    {
        $version = $this->written();
        $this->assertRefused('Only an approved version', fn () => app(SendAgain::class)->handle($version->id));
        config(['intentscore.token' => null]);
        $this->approve($version);

        $this->assertState(ProposalState::SendingFailed, $version);
        $this->assertNotNull(SentProposal::sole()->failure_reason);

        config(['intentscore.token' => 'secret-test-token']);
        $this->portalAnswers();
        app(SendAgain::class)->handle($version->id);

        $this->assertState(ProposalState::Sent, $version);
        $this->assertNull(SentProposal::sole()->failure_reason);
        $this->assertSame(['approved', 'sending_started', 'sending_started'], array_column($this->audit(), 0));
        $this->assertRefused('Only an approved version', fn () => app(SendAgain::class)->handle($version->id));
    }
}
