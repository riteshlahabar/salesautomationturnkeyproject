<?php

namespace Modules\IntentScore\Events;

/** The interest in a proposal rose to the highest level. Fired once per proposal, like MeetingBooked. */
final readonly class HighInterestReached
{
    public function __construct(public int $proposalId) {}
}
