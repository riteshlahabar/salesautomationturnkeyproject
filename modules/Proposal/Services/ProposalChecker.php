<?php

namespace Modules\Proposal\Services;

use Modules\Proposal\Checks\ConfidentialCheck;
use Modules\Proposal\Checks\PortalCheck;
use Modules\Proposal\Checks\PriceAndScopeCheck;
use Modules\Proposal\Checks\ProposalCheck;
use Modules\Proposal\Checks\ResearchCheck;
use Modules\Proposal\Data\CheckResult;
use Modules\Proposal\Models\ProposalVersion;

/** Runs every check in code, each time it is asked, so a result can never be old. */
class ProposalChecker
{
    /** @var list<ProposalCheck> */
    private readonly array $checks;

    public function __construct(PriceAndScopeCheck $scope, ResearchCheck $research, ConfidentialCheck $confidential, PortalCheck $portal)
    {
        $this->checks = [$scope, $research, $confidential, $portal];
    }

    /** @return list<CheckResult> Nothing for a version that is not written yet */
    public function run(ProposalVersion $version): array
    {
        $content = $version->writtenContent();

        return $content === null ? [] : array_map(
            fn (ProposalCheck $check): CheckResult => new CheckResult($check->label(), $check->problems($version, $content)),
            $this->checks,
        );
    }

    /** @return list<string> */
    public function problems(ProposalVersion $version): array
    {
        return array_merge(...array_map(fn (CheckResult $result): array => $result->problems, $this->run($version)));
    }
}
