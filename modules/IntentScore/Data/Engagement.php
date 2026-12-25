<?php

namespace Modules\IntentScore\Data;

use Carbon\CarbonImmutable;
use Modules\IntentScore\Enums\IntentLevel;

/** The numbers of one proposal at this moment. */
final readonly class Engagement
{
    /** @param  array<string, int>  $sectionSeconds  Section => seconds */
    public function __construct(
        public int $score,
        public IntentLevel $level,
        public int $visits,
        public int $repeatVisits,
        public int $activeSeconds,
        public array $sectionSeconds,
        public int $ctaClicks,
        public int $bookings,
        public ?CarbonImmutable $lastActivityAt,
    ) {}
}
