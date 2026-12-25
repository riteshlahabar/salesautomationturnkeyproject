<?php

namespace Modules\IntentScore\Data;

use Carbon\CarbonImmutable;

/** One thing a visitor did. The booking fields are filled for a booked meeting only. */
final readonly class PortalEvent
{
    public function __construct(
        public string $id,
        public string $externalId,
        public string $type,
        public ?string $section,
        public ?string $label,
        public ?int $durationMs,
        public ?string $bookingName,
        public ?string $bookingWhatsapp,
        public ?CarbonImmutable $bookingStartsAt,
        public CarbonImmutable $occurredAt,
    ) {}
}
