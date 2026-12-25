<?php

namespace Modules\IntentScore\Actions;

use Modules\IntentScore\Contracts\ProposalBusinesses;
use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Enums\BusinessStatus;

/** Tells the Leads module how far the business of a proposal is. */
class ReportProposalStep
{
    /** @param  ProposalBusinesses|null  $businesses  Null until the Proposal module binds it; then nothing is told */
    public function __construct(
        private readonly ReportBusinessStep $report,
        private readonly ?ProposalBusinesses $businesses = null,
    ) {}

    public function handle(int $proposalId, BusinessStatus $status): void
    {
        $businessId = $this->businesses?->businessIds([$proposalId])[$proposalId] ?? null;

        if ($businessId !== null) {
            $this->report->handle($businessId, $status);
        }
    }
}
