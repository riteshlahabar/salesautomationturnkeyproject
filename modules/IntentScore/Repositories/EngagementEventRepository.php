<?php

namespace Modules\IntentScore\Repositories;

use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\EventFeed;

class EngagementEventRepository
{
    private const string FEED = 'events';

    public function feed(): EventFeed
    {
        return EventFeed::query()->createOrFirst(['name' => self::FEED]);
    }

    /** Holds the row until the transaction ends, so a second run waits. */
    public function lockedFeed(): EventFeed
    {
        return EventFeed::query()->where('name', self::FEED)->lockForUpdate()->firstOrFail();
    }

    /**
     * Saves the event, or gives null when it was saved before.
     *
     * @param  array<string, mixed>  $values
     */
    public function saveNew(string $portalEventId, array $values): ?EngagementEvent
    {
        $event = EngagementEvent::query()->createOrFirst(['portal_event_id' => $portalEventId], $values);

        return $event->wasRecentlyCreated ? $event : null;
    }

    /** @return list<int> */
    public function idsOfUntoldMeetings(): array
    {
        return EngagementEvent::query()
            ->where('type', EngagementEvent::MEETING_BOOKED)
            ->whereNull('announced_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    /** Null when another run was first. Call it inside a transaction. */
    public function claimMeeting(int $id): ?EngagementEvent
    {
        $isClaimed = EngagementEvent::query()->whereKey($id)->whereNull('announced_at')
            ->update(['announced_at' => now()]) === 1;

        return $isClaimed ? EngagementEvent::query()->with('sentProposal')->find($id) : null;
    }
}
