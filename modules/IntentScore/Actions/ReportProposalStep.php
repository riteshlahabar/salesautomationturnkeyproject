<?php

namespace Modules\IntentScore\Actions;

use Modules\IntentScore\Contracts\ProposalBusinesses;
use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Enums\BusinessStatus;

/** Tells the Leads module how far the business of a proposal is. */
class ReportProposalStep
{
    public function __construct(
        private readonly ReportBusinessStep $report,
        private readonly ProposalBusinesses $businesses,
    ) {}

    public function handle(int $proposalId, BusinessStatus $status): void
    {
        $businessId = $this->businesses->businessIds([$proposalId])[$proposalId] ?? null;

        if ($businessId !== null) {
            $this->report->handle($businessId, $status);
        }
    }
}
