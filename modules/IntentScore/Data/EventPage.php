<?php

namespace Modules\IntentScore\Data;

final readonly class EventPage
{
    /** @param  list<PortalEvent>  $events */
    public function __construct(
        public array $events,
        public string $nextAfter,
        public bool $hasMore,
    ) {}
}
