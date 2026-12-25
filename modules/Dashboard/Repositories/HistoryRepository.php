<?php

namespace Modules\Dashboard\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Demo\Models\DemoVersion;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\Proposal\Models\Proposal;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;

/** Everything that happened with one client. */
class HistoryRepository
{
    /** With the business, the versions with who decided, and the result. */
    public function proposal(int $proposalId): ?Proposal
    {
        return Proposal::query()
            ->with([
                'business:id,business_name,created_at',
                'versions:id,proposal_id,version,status,decided_by,decided_at',
                'versions.decider:id,name',
                'result.recorder:id,name',
            ])
            ->find($proposalId);
    }

    /** @return Collection<int, ResearchDossier> Finished, with the score */
    public function research(int $businessId): Collection
    {
        return ResearchDossier::query()
            ->with('score:id,dossier_id,total')
            ->where('business_id', $businessId)
            ->whereNotNull('completed_at')
            ->orderBy('version')
            ->get();
    }

    /** @return Collection<int, Solution> That got their price */
    public function solutions(int $businessId): Collection
    {
        return Solution::query()
            ->where('business_id', $businessId)
            ->where('status', SolutionStatus::Ready)
            ->whereNotNull('announced_at')
            ->orderBy('version')
            ->get(['id', 'version', 'title', 'announced_at']);
    }

    /** @return Collection<int, DemoVersion> That passed their test; "passed_at" is the first time */
    public function demos(int $businessId): Collection
    {
        return DemoVersion::query()
            ->select(['id', 'demo_id', 'version'])
            ->whereRelation('demo', 'business_id', $businessId)
            ->whereRelation('tests', 'is_publishable', true)
            ->withMin(['tests as passed_at' => fn (Builder $tests) => $tests->where('is_publishable', true)], 'created_at')
            ->withCasts(['passed_at' => 'datetime'])
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, EngagementEvent> The newest visits, clicks and meetings */
    public function events(SentProposal $proposal, int $limit): Collection
    {
        return $proposal->events()
            ->whereIn('type', [EngagementRepository::PAGE_OPENED, EngagementEvent::MEETING_BOOKED, ...EngagementRepository::CLICKS])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
