<?php

namespace Modules\Demo\Data;

/** What the demo must show. Holds nothing confidential: no cost, margin, price or technical design. */
final readonly class DemoSpec
{
    /**
     * @param  list<array{name: string, purpose: string, elements: list<string>}>  $screens
     * @param  list<array{name: string, steps: list<string>}>  $workflows
     * @param  list<string>  $simulated  features the demo only imitates; it must say so
     */
    public function __construct(
        public int $solutionId,
        public int $businessId,
        public string $title,
        public string $summary,
        public array $screens,
        public array $workflows,
        public array $simulated,
    ) {}
}
