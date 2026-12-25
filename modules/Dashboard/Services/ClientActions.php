<?php

namespace Modules\Dashboard\Services;

use Modules\Dashboard\Data\NextAction;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Repositories\EngagementRepository;
use Modules\Dashboard\Support\ProposalName;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\Shared\Support\DisplayTime;

/** Actions about clients who have a proposal. Ask for the rights before using it. */
class ClientActions
{
    private const int OF_EACH_KIND = 3;

    /** Interest older than this is no reason to call today. */
    private const int WARM_DAYS = 7;

    /** A proposal that was not opened gets a reminder between these days after it was sent. */
    private const int UNOPENED_AFTER_DAYS = 3;

    private const int UNOPENED_UNTIL_DAYS = 14;

    public function __construct(
        private readonly EngagementRepository $proposals,
        private readonly Links $links,
    ) {}

    /** @return list<NextAction> Meetings of today and tomorrow, and those without a readable time */
    public function meetings(): array
    {
        $dayAfterTomorrow = DashboardPeriod::startOfToday()->addDays(2);

        return $this->proposals->meetingsFrom(now(), self::OF_EACH_KIND)
            ->filter(fn (EngagementEvent $meeting): bool => $meeting->booking_starts_at === null || $meeting->booking_starts_at->lt($dayAfterTomorrow))
            ->map(fn (EngagementEvent $meeting): NextAction => new NextAction(
                $meeting->booking_starts_at === null
                    ? 'Ask for the time of the meeting about '.ProposalName::of($meeting->sentProposal)
                    : 'Prepare the meeting about '.ProposalName::of($meeting->sentProposal),
                $meeting->booking_starts_at === null
                    ? 'A client booked a meeting, but its time could not be read.'
                    : 'It starts on '.DisplayTime::format($meeting->booking_starts_at).'.',
                $this->links->engagement($meeting->sentProposal->proposal_id),
            ))
            ->values()
            ->all();
    }

    /** @return list<NextAction> */
    public function calls(): array
    {
        return $this->proposals->toCall(now()->subDays(self::WARM_DAYS), self::OF_EACH_KIND)
            ->map(fn (SentProposal $proposal): NextAction => new NextAction(
                'Call the client of '.ProposalName::of($proposal),
                "High interest and no meeting yet: score {$proposal->intent_score}, {$proposal->visits} visits, last seen on ".DisplayTime::format($proposal->last_activity_at).'.',
                $this->links->engagement($proposal->proposal_id),
            ))
            ->all();
    }

    /** @return list<NextAction> */
    public function failedSendings(): array
    {
        return $this->proposals->failedSendings(self::OF_EACH_KIND)
            ->map(fn (SentProposal $proposal): NextAction => new NextAction(
                'Send '.ProposalName::of($proposal).' again',
                'It was not sent: '.$proposal->failure_reason,
                $this->links->engagement($proposal->proposal_id),
            ))
            ->all();
    }

    /** @return list<NextAction> */
    public function neverOpened(): array
    {
        return $this->proposals
            ->neverOpened(now()->subDays(self::UNOPENED_UNTIL_DAYS), now()->subDays(self::UNOPENED_AFTER_DAYS), self::OF_EACH_KIND)
            ->map(fn (SentProposal $proposal): NextAction => new NextAction(
                'Ask the client of '.ProposalName::of($proposal).' if the link arrived',
                'Sent on '.DisplayTime::format($proposal->latestVersion->sent_at).' and not opened yet.',
                $this->links->engagement($proposal->proposal_id),
            ))
            ->all();
    }
}
