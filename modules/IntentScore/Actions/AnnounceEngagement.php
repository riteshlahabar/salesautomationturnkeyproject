<?php

namespace Modules\IntentScore\Actions;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\IntentScore\Events\HighInterestReached;
use Modules\IntentScore\Events\MeetingBooked;
use Modules\IntentScore\Repositories\EngagementEventRepository;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Modules\Leads\Enums\BusinessStatus;

/**
 * Tells other modules about booked meetings and high interest, once each. The mark and the app
 * event share a transaction: after a crash or a listener that failed, it is told again next time.
 */
class AnnounceEngagement
{
    public function __construct(
        private readonly EngagementEventRepository $events,
        private readonly SentProposalRepository $proposals,
        private readonly ReportProposalStep $step,
    ) {}

    public function handle(): void
    {
        foreach ($this->events->idsOfUntoldMeetings() as $id) {
            $this->tell(function () use ($id): void {
                $meeting = $this->events->claimMeeting($id);

                if ($meeting !== null) {
                    $this->step->handle($meeting->sentProposal->proposal_id, BusinessStatus::MeetingBooked);
                    event(new MeetingBooked($meeting->sentProposal->proposal_id, $meeting->id));
                }
            });
        }

        foreach ($this->proposals->idsWithUntoldHighInterest() as $id) {
            $this->tell(function () use ($id): void {
                $proposal = $this->proposals->claimHighInterest($id);

                if ($proposal !== null) {
                    $this->step->handle($proposal->proposal_id, BusinessStatus::HighInterest);
                    event(new HighInterestReached($proposal->proposal_id));
                }
            });
        }
    }

    /** A listener that fails is reported and does not stop the rest. */
    private function tell(Closure $work): void
    {
        rescue(fn () => DB::transaction($work));
    }
}
