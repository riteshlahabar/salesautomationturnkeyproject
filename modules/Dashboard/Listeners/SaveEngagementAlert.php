<?php

namespace Modules\Dashboard\Listeners;

use Modules\Dashboard\Enums\AlertKind;
use Modules\Dashboard\Repositories\AlertRepository;
use Modules\IntentScore\Events\HighInterestReached;
use Modules\IntentScore\Events\MeetingBooked;

/** Runs inside the transaction of the event, so it only saves one row. A repeated event changes nothing. */
class SaveEngagementAlert
{
    public function __construct(private readonly AlertRepository $alerts) {}

    public function handle(MeetingBooked|HighInterestReached $event): void
    {
        $event instanceof MeetingBooked
            ? $this->alerts->add(AlertKind::MeetingBooked, $event->proposalId, $event->engagementEventId)
            : $this->alerts->add(AlertKind::HighInterest, $event->proposalId);
    }
}
