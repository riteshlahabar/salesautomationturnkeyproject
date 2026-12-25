<?php

namespace Modules\IntentScore\Services;

use Illuminate\Support\Facades\Log;
use Modules\IntentScore\Data\EventPage;
use Modules\IntentScore\Data\PortalEvent;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;
use Modules\IntentScore\Models\EngagementEvent;

/**
 * Reads a page of events. A page that is wrong as a whole is refused, so nothing is passed over.
 * One wrong event is left out and logged, because it would stop all later ones for ever.
 */
class EventAnswer
{
    public function __construct(
        private readonly VisitorText $text,
        private readonly PortalTime $time,
    ) {}

    /** @param  array<mixed>  $answer */
    public function page(array $answer, ?string $after): EventPage
    {
        $rows = $answer['data'] ?? null;
        $next = $answer['next_after'] ?? null;
        $hasMore = $answer['has_more'] ?? null;

        if (! is_array($rows) || ! is_bool($hasMore) || ! is_string($next) || preg_match('/\A\d{1,18}-\d{1,18}\z/', $next) !== 1) {
            throw new PortalInvalidAnswer('The IntentScore portal sent a list of events that cannot be read.');
        }

        if ($hasMore && $next === $after) {
            throw new PortalInvalidAnswer('The IntentScore portal keeps sending the same page of events.');
        }

        $events = array_values(array_filter(array_map($this->event(...), $rows)));

        if (count($events) < count($rows)) {
            Log::warning('IntentScore: events that cannot be read were left out.', ['after' => $after, 'left_out' => count($rows) - count($events)]);
        }

        return new EventPage($events, $next, $hasMore);
    }

    private function event(mixed $row): ?PortalEvent
    {
        $id = $row['id'] ?? null;
        $externalId = $row['external_id'] ?? null;
        $type = $row['type'] ?? null;
        $occurredAt = $this->time->read($row['occurred_at'] ?? null);

        $isReadable = is_string($id) && preg_match('/\A(event|booking)-\d{1,18}\z/', $id) === 1
            && is_string($externalId) && preg_match('/\A[A-Za-z0-9._-]{1,100}\z/', $externalId) === 1
            && is_string($type) && preg_match('/\A[a-z_]{1,60}\z/', $type) === 1
            && $occurredAt !== null;

        if (! $isReadable) {
            return null;
        }

        $duration = $row['duration_ms'] ?? null;
        $booking = $type === EngagementEvent::MEETING_BOOKED && is_array($row['booking'] ?? null) ? $row['booking'] : [];

        return new PortalEvent(
            $id,
            $externalId,
            $type,
            $this->text->clean($row['section'] ?? null, 60),
            $this->text->clean($row['label'] ?? null, 200),
            is_int($duration) && $duration >= 0 && $duration <= 86_400_000 ? $duration : null,
            $this->text->clean($booking['name'] ?? null, 120),
            $this->text->phone($booking['whatsapp'] ?? null),
            $this->time->read($booking['starts_at'] ?? null),
            $occurredAt,
        );
    }
}
