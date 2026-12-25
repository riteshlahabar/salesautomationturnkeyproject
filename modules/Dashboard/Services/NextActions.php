<?php

namespace Modules\Dashboard\Services;

use Modules\Dashboard\Data\AiMonth;
use Modules\Dashboard\Data\NextAction;
use Modules\Dashboard\Enums\Area;

/**
 * The next best actions, most urgent first: clients who wait, then what stops the work, then new chances.
 * Worked out in code from the numbers; no AI.
 */
class NextActions
{
    private const int SHOWN = 10;

    public function __construct(
        private readonly DashboardAccess $access,
        private readonly ClientActions $clients,
        private readonly RepairActions $repairs,
    ) {}

    /** @return list<NextAction> */
    public function list(?AiMonth $ai): array
    {
        $seesProposals = $this->access->allows(Area::Proposals);

        return array_slice([
            ...$seesProposals ? $this->clients->meetings() : [],
            ...$seesProposals ? $this->clients->calls() : [],
            ...$this->repairs->aiLimit($ai),
            ...$seesProposals ? $this->clients->failedSendings() : [],
            ...$this->access->allows(Area::Solutions) ? $this->repairs->solutions() : [],
            ...$this->access->allows(Area::Demos) ? $this->repairs->demos() : [],
            ...$seesProposals ? $this->clients->neverOpened() : [],
            ...$this->access->allows(Area::Businesses) ? $this->repairs->reviewRows() : [],
            ...$this->access->allows(Area::Research) ? $this->repairs->research() : [],
            ...$this->access->allows(Area::Research) ? $this->repairs->opportunities() : [],
        ], 0, self::SHOWN);
    }
}
