<?php

namespace Modules\Solution\Data;

/** The AI's answer after our own checks, ready to be saved. */
final readonly class CheckedDesign
{
    /**
     * @param  array<string, mixed>  $solution  Fields of a Solution
     * @param  list<array<string, mixed>>  $modules  Fields of each SolutionModule
     */
    public function __construct(
        public array $solution,
        public array $modules,
    ) {}
}
