<?php

namespace Modules\Proposal\Data;

final readonly class CheckResult
{
    /** @param  list<string>  $problems  Empty when the check is passed */
    public function __construct(public string $label, public array $problems) {}
}
