<?php

namespace Modules\Proposal\Repositories;

use Illuminate\Support\Collection;
use Modules\IntentScore\Contracts\ProposalBusinesses;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Repositories\DossierRepository;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;

class ProposalRepository implements ProposalBusinesses
{
    public function __construct(private readonly DossierRepository $dossiers) {}

    /** Call it inside a transaction: the lock gives every version its own number. */
    public function lockForBusiness(int $businessId): Proposal
    {
        $proposal = Proposal::query()->firstOrCreate(['business_id' => $businessId]);

        return Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
    }

    /**
     * For a change by a person, who must have seen the newest version. Call it inside a transaction.
     *
     * @throws ActionRefused
     */
    public function lockNewest(int $versionId): ProposalVersion
    {
        $proposalId = ProposalVersion::query()->findOrFail($versionId)->proposal_id;
        $newest = Proposal::query()->lockForUpdate()->findOrFail($proposalId)->latestVersion()->firstOrFail();

        return $newest->id === $versionId
            ? $newest
            : throw new ActionRefused('There is a newer version of this proposal. Look at it first.');
    }

    /**
     * For the result of a proposal. Call it inside a transaction.
     *
     * @throws ActionRefused
     */
    public function lockSent(int $proposalId): Proposal
    {
        $proposal = Proposal::query()->lockForUpdate()->findOrFail($proposalId);

        return $proposal->isSent()
            ? $proposal
            : throw new ActionRefused('This proposal was not sent yet, so it cannot be won or lost.');
    }

    public function version(int $proposalId, int $version): ?ProposalVersion
    {
        return ProposalVersion::query()->where('proposal_id', $proposalId)->where('version', $version)->first();
    }

    public function isNewest(ProposalVersion $version): bool
    {
        return ! ProposalVersion::query()
            ->where('proposal_id', $version->proposal_id)
            ->where('version', '>', $version->version)
            ->exists();
    }

    public function latestWritten(Proposal $proposal): ?ProposalVersion
    {
        return $proposal->versions()->whereNotNull('content')->orderByDesc('version')->first();
    }

    public function newestPricedSolutionId(int $businessId): ?int
    {
        return Solution::query()
            ->where('business_id', $businessId)
            ->where('status', SolutionStatus::Ready)
            ->orderByDesc('version')
            ->value('id');
    }

    public function businessOfSolution(int $solutionId): ?int
    {
        return Solution::query()->whereKey($solutionId)->value('business_id');
    }

    /** @return Collection<int, ResearchClaim> The research that the solution was made from, by claim id */
    public function claims(int $solutionId): Collection
    {
        return $this->dossiers->claims(Solution::query()->with('dossier')->findOrFail($solutionId)->dossier);
    }

    public function businessIds(array $proposalIds): array
    {
        return Proposal::query()->whereKey($proposalIds)->pluck('business_id', 'id')->all();
    }

    public function isUsed(int $businessId): bool
    {
        return Proposal::query()->where('business_id', $businessId)->exists();
    }
}
