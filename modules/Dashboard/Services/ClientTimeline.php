<?php

namespace Modules\Dashboard\Services;

use Modules\Dashboard\Data\TimelineItem;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Repositories\EngagementRepository;
use Modules\Dashboard\Repositories\HistoryRepository;
use Modules\Dashboard\Support\ClickName;
use Modules\Demo\Models\DemoVersion;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Models\SentVersion;
use Modules\Leads\Models\Business;
use Modules\Proposal\Enums\ProposalOutcome;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalResult;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Research\Models\ResearchDossier;
use Modules\Shared\Support\DisplayTime;
use Modules\Shared\Support\Money;
use Modules\Solution\Models\Solution;

/** One list of all that happened with a client, newest first. Each part only for roles that have its menu. */
class ClientTimeline
{
    /** Visits, clicks and meetings; the other steps are few and always shown. */
    public const int MOST_EVENTS = 100;

    public function __construct(
        private readonly HistoryRepository $history,
        private readonly DashboardAccess $access,
    ) {}

    /** @return list<TimelineItem> */
    public function of(SentProposal $sent): array
    {
        $proposal = $this->history->proposal($sent->proposal_id);

        // In the order of the work, so steps of the same second stay in that order.
        $items = [
            ...$proposal === null ? [] : $this->beforeProposal($proposal->business),
            ...$this->access->allows(Area::Proposals) ? $this->sinceApproval($sent, $proposal) : [],
        ];

        usort($items, fn (TimelineItem $one, TimelineItem $other): int => $one->time <=> $other->time);

        return array_reverse($items);
    }

    /** @return list<TimelineItem> */
    private function beforeProposal(Business $business): array
    {
        return [
            ...$this->access->allows(Area::Businesses) ? [new TimelineItem($business->created_at, 'Business added', $business->business_name)] : [],
            ...$this->access->allows(Area::Research) ? $this->history->research($business->id)->map($this->research(...)) : [],
            ...$this->access->allows(Area::Solutions) ? $this->history->solutions($business->id)->map($this->solution(...)) : [],
            ...$this->access->allows(Area::Demos) ? $this->history->demos($business->id)->map($this->demo(...)) : [],
        ];
    }

    /** @return list<TimelineItem> */
    private function sinceApproval(SentProposal $sent, ?Proposal $proposal): array
    {
        return [
            ...$proposal === null ? [] : $proposal->versions->where('status', VersionStatus::Approved)->sortBy('version')->map($this->approval(...)),
            ...$sent->versions->sortBy('version')->map($this->sending(...)),
            ...$this->history->events($sent, self::MOST_EVENTS)->reverse()->map($this->event(...)),
            ...$proposal?->result === null ? [] : [$this->result($proposal->result)],
        ];
    }

    private function research(ResearchDossier $dossier): TimelineItem
    {
        return new TimelineItem(
            $dossier->completed_at,
            'Research finished',
            "Version {$dossier->version}".($dossier->score === null ? '' : ", score {$dossier->score->total} of 100"),
        );
    }

    private function solution(Solution $solution): TimelineItem
    {
        return new TimelineItem($solution->announced_at, 'Solution ready', $this->join(["Version {$solution->version}", $solution->title]));
    }

    private function demo(DemoVersion $version): TimelineItem
    {
        return new TimelineItem($version->passed_at, 'Demo passed its test', "Version {$version->version}");
    }

    private function approval(ProposalVersion $version): TimelineItem
    {
        return new TimelineItem(
            $version->decided_at,
            'Proposal approved',
            "Version {$version->version}".($version->decider === null ? '' : " by {$version->decider->name}"),
        );
    }

    private function sending(SentVersion $version): TimelineItem
    {
        return new TimelineItem($version->sent_at, 'Proposal sent', "Version {$version->version}");
    }

    private function event(EngagementEvent $event): TimelineItem
    {
        return match ($event->type) {
            EngagementRepository::PAGE_OPENED => new TimelineItem($event->occurred_at, 'Proposal opened', $event->version === null ? '' : "Version {$event->version}"),
            EngagementEvent::MEETING_BOOKED => new TimelineItem($event->occurred_at, 'Meeting booked', $this->join([
                $event->booking_starts_at === null ? 'Time not known' : 'For '.DisplayTime::format($event->booking_starts_at),
                $event->booking_name,
            ])),
            default => new TimelineItem($event->occurred_at, 'Clicked: '.ClickName::of($event->type), $this->join([$event->label, $event->section])),
        };
    }

    private function result(ProposalResult $result): TimelineItem
    {
        return new TimelineItem($result->decided_at, $result->outcome->getLabel(), $this->join([
            ...$result->outcome === ProposalOutcome::Won
                ? ['Deal value '.Money::format($result->deal_value_paise), 'advance received '.Money::format($result->advance_paise)]
                : [$result->lost_reason->getLabel(), $result->note],
            $result->recorder === null ? null : "saved by {$result->recorder->name}",
        ]));
    }

    /** @param  list<string|null>  $parts */
    private function join(array $parts): string
    {
        return implode(', ', array_filter($parts, filled(...)));
    }
}
