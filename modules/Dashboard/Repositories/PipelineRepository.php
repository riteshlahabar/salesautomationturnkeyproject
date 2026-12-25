<?php

namespace Modules\Dashboard\Repositories;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Modules\Dashboard\Data\UploadTotals;
use Modules\Demo\Models\Demo;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Proposal\Models\Proposal;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;

/** How much reached each step since a time. A business or a proposal counts once, however often it is repeated. */
class PipelineRepository
{
    public function businesses(DateTimeInterface $from): int
    {
        return Business::query()->where('created_at', '>=', $from)->count();
    }

    public function uploads(DateTimeInterface $from): UploadTotals
    {
        $uploads = LeadImportBatch::query()->where('created_at', '>=', $from)
            ->toBase()->get(['total_count', 'added_count', 'duplicate_count']);

        return new UploadTotals(
            (int) $uploads->sum('total_count'),
            (int) $uploads->sum('added_count'),
            (int) $uploads->sum('duplicate_count'),
        );
    }

    public function researched(DateTimeInterface $from): int
    {
        return $this->finishedResearch($from)->distinct()->count('business_id');
    }

    public function qualified(DateTimeInterface $from): int
    {
        return $this->finishedResearch($from)->whereRelation('score', 'is_qualified', true)->distinct()->count('business_id');
    }

    public function solutions(DateTimeInterface $from): int
    {
        return Solution::query()
            ->where('status', SolutionStatus::Ready)
            ->where('announced_at', '>=', $from)
            ->distinct()
            ->count('business_id');
    }

    /** Demos that passed their test. */
    public function demos(DateTimeInterface $from): int
    {
        return Demo::query()
            ->whereHas('versions.tests', fn (Builder $tests) => $tests
                ->where('demo_tests.is_publishable', true)
                ->where('demo_tests.created_at', '>=', $from))
            ->distinct()
            ->count('business_id');
    }

    /** Counts when the first version was started, once its texts are written. */
    public function proposalsMade(DateTimeInterface $from): int
    {
        return Proposal::query()
            ->where('created_at', '>=', $from)
            ->whereHas('versions', fn (Builder $versions) => $versions->whereNotNull('content'))
            ->count();
    }

    /** First sendings only: a new version of a proposal is not a new proposal. */
    public function proposalsSent(DateTimeInterface $from): int
    {
        return SentProposal::query()
            ->whereHas('versions', fn (Builder $versions) => $versions->where('sent_at', '>=', $from))
            ->whereDoesntHave('versions', fn (Builder $versions) => $versions->where('sent_at', '<', $from))
            ->count();
    }

    public function proposalsOpened(DateTimeInterface $from): int
    {
        return $this->proposalsWithEvent(EngagementRepository::PAGE_OPENED, $from);
    }

    public function highInterest(DateTimeInterface $from): int
    {
        return SentProposal::query()->where('high_interest_announced_at', '>=', $from)->count();
    }

    public function proposalsWithMeeting(DateTimeInterface $from): int
    {
        return $this->proposalsWithEvent(EngagementEvent::MEETING_BOOKED, $from);
    }

    private function proposalsWithEvent(string $type, DateTimeInterface $from): int
    {
        return EngagementEvent::query()
            ->where('type', $type)
            ->where('occurred_at', '>=', $from)
            ->distinct()
            ->count('sent_proposal_id');
    }

    /** @return Builder<ResearchDossier> */
    private function finishedResearch(DateTimeInterface $from): Builder
    {
        return ResearchDossier::query()->where('completed_at', '>=', $from);
    }
}
