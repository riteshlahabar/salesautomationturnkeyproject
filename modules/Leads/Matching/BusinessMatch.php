<?php

namespace Modules\Leads\Matching;

final readonly class BusinessMatch
{
    /**
     * @param  bool  $isCertain  true: a duplicate; false: a person must decide
     * @param  non-empty-array<string, string>  $reasons  field => message
     */
    public function __construct(
        public Candidate $candidate,
        public bool $isCertain,
        public array $reasons,
    ) {}
}
