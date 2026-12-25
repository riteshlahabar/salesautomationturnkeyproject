<?php

namespace Modules\Research\Events;

/**
 * Fired after commit when a finished score reaches the set threshold. A new research version
 * can fire it again, and so can a crash right after firing, so listeners must allow repeats.
 */
final readonly class OpportunityQualified
{
    public function __construct(public int $businessId) {}
}
