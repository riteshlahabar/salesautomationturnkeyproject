<?php

namespace Modules\IntentScore\Data;

final readonly class PullResult
{
    public function __construct(public int $newEvents, public int $refreshedProposals) {}
}
