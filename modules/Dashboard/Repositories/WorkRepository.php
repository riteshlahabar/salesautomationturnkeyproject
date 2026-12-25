<?php

namespace Modules\Dashboard\Repositories;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\Demo;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Models\LeadImportRow;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\Proposal;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Repositories\DossierRepository;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;

/** Work as it is now. Only the newest version for a business counts: an old one that failed is nobody's work. */
class WorkRepository
{
    public function __construct(private readonly DossierRepository $dossiers) {}

    public function rowsToReview(): int
    {
        return $this->reviewRows()->count();
    }

    /** The oldest upload that still has rows to review. */
    public function uploadToReview(): ?int
    {
        return $this->reviewRows()->min('lead_import_batch_id');
    }

    public function research(DossierStatus $status): int
    {
        return $this->dossiers->newest()->where('status', $status)->count();
    }

    public function solutions(SolutionStatus $status): int
    {
        return $this->newestSolutions()->where('status', $status)->count();
    }

    public function demos(DemoStatus $status): int
    {
        return $this->newestDemos()->where('status', $status)->count();
    }

    public function proposals(VersionStatus $status): int
    {
        return Proposal::query()->whereRelation('latestVersion', 'status', $status)->count();
    }

    /** @return Collection<int, Solution> With the business; oldest first */
    public function stoppedSolutions(int $limit): Collection
    {
        return $this->newestSolutions()
            ->select(['id', 'business_id', 'status', 'status_reason'])
            ->with('business:id,business_name')
            ->whereRelation('business', 'is_active', true)
            ->whereIn('status', [SolutionStatus::NeedsPerson, SolutionStatus::Failed])
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, Demo> With the business; oldest first */
    public function stoppedDemos(int $limit): Collection
    {
        return $this->newestDemos()
            ->select(['id', 'business_id', 'status', 'failure_reason'])
            ->with('business:id,business_name')
            ->whereRelation('business', 'is_active', true)
            ->whereIn('status', [DemoStatus::Blocked, DemoStatus::Failed])
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, ResearchDossier> With business and score; best score first */
    public function bestNewOpportunities(DateTimeInterface $from, int $limit): Collection
    {
        $query = $this->dossiers->newest()
            ->with(['business:id,business_name', 'score:id,dossier_id,total,explanation'])
            ->whereRelation('business', 'is_active', true)
            ->whereRelation('score', 'is_qualified', true)
            ->where('completed_at', '>=', $from);
        $this->dossiers->sortByScore($query, 'desc');

        return $query->orderBy('id')->limit($limit)->get();
    }

    /** @return Builder<LeadImportRow> */
    private function reviewRows(): Builder
    {
        return LeadImportRow::query()->where('status', ImportRowStatus::Review);
    }

    /** @return Builder<Solution> The newest of each business */
    public function newestSolutions(): Builder
    {
        return Solution::query()->whereNotExists(fn (QueryBuilder $newer) => $newer
            ->from('solutions as newer')
            ->whereColumn('newer.business_id', 'solutions.business_id')
            ->whereColumn('newer.version', '>', 'solutions.version'));
    }

    /** @return Builder<Demo> Of the newest solution of each business */
    private function newestDemos(): Builder
    {
        return Demo::query()->whereNotExists(fn (QueryBuilder $newer) => $newer
            ->from('solutions as newer')
            ->whereColumn('newer.business_id', 'demos.business_id')
            ->whereColumn('newer.id', '>', 'demos.solution_id'));
    }
}
