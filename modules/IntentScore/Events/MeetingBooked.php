<?php

namespace Modules\IntentScore\Events;

/**
 * A client booked a meeting. Fired once, inside the transaction that marks it as told: what a
 * listener saves or queues in the database is kept or lost together with the mark. A listener that
 * fails is tried again at the next run, so slow or outside work belongs in a queued listener.
 */
final readonly class MeetingBooked
{
    /** @param  int  $engagementEventId  The saved event, with the name, number and time of the meeting */
    public function __construct(public int $proposalId, public int $engagementEventId) {}
}
