<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Leads\Models\Business;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Jobs\WriteProposal;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\Freshness;
use Modules\Proposal\Services\InputReader;
use Modules\Proposal\Services\VersionWriter;

/**
 * Makes the next version when the solution, price, demo or details are new, and has it written.
 * Calling it again changes nothing, and texts that still fit are used again instead of paid for again.
 */
class StartProposal
{
    public function __construct(
        private readonly InputReader $inputs,
        private readonly ProposalRepository $proposals,
        private readonly Freshness $freshness,
        private readonly VersionWriter $versions,
    ) {}

    /**
     * @param  bool  $retryFailed  A person asks again. A repeated event never does, because the AI may already be paid
     * @return ProposalVersion|null Null while the solution has no price or no demo that can be sent
     */
    public function handle(int $businessId, bool $retryFailed = false): ?ProposalVersion
    {
        return DB::transaction(function () use ($businessId, $retryFailed): ?ProposalVersion {
            // The lock makes a second event for the same business wait, so an older state is never saved last.
            $input = $this->inputs->read(Business::query()->lockForUpdate()->findOrFail($businessId));

            if ($input === null) {
                return null;
            }

            $proposal = $this->proposals->lockForBusiness($businessId);
            $latest = $proposal->latestVersion;

            if ($latest === null || $this->freshness->difference($latest, $input) !== null) {
                $written = $this->proposals->latestWritten($proposal);
                $isSameScope = $written?->input()->offer->scope() === $input->offer->scope();
                $latest = $this->versions->add($proposal, $input, $isSameScope ? $written->writtenContent() : null);
            } elseif ($retryFailed && $latest->status === VersionStatus::Failed) {
                $latest->update(['status' => VersionStatus::Writing, 'failure_reason' => null]);
            }

            if ($latest->status === VersionStatus::Writing) {
                WriteProposal::dispatch($latest->id)->afterCommit();
            }

            return $latest;
        });
    }
}
