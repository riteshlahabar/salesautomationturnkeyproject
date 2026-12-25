<?php

namespace Modules\Solution\Data;

/**
 * All that a client may know about a solution. Never add cost, hours, margin, minimum price,
 * negotiation range, readiness, flags or risks here.
 */
final readonly class ClientSolution
{
    /**
     * @param  list<array{title: string, description: string}>  $needs
     * @param  list<array{name: string, description: string}>  $modules
     * @param  list<array{name: string, description: string, price_paise: int}>  $optionalModules  Not in the price
     * @param  list<array{measure: string, baseline: string, assumptions: string, method: string, range: string, limitations: string, confidence: string}>  $impacts  Estimates, never a promise
     * @param  int  $pricePaise  Always whole rupees
     * @param  list<array{name: string, percent: int, amount_paise: int}>  $milestones  Add up to the price
     */
    public function __construct(
        public int $solutionId,
        public int $businessId,
        public int $version,
        public string $title,
        public string $summary,
        public array $needs,
        public array $modules,
        public array $optionalModules,
        public array $impacts,
        public int $pricePaise,
        public array $milestones,
    ) {}
}
