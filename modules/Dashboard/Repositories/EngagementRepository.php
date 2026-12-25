<?php

namespace Modules\Dashboard\Repositories;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\IntentScore\Enums\IntentLevel;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;

/** Sent proposals and what their visitors did, from the tables of IntentScore. */
class EngagementRepository
{
    /** Event types of the portal. */
    public const string PAGE_OPENED = 'page_opened';

    public const array CLICKS = ['cta_clicked', 'contact_clicked', 'whatsapp_clicked', 'calendar_clicked', 'email_clicked'];

    private const int SHOWN = 20;

    public function find(int $proposalId): ?SentProposal
    {
        return SentProposal::query()->with('latestVersion')->where('proposal_id', $proposalId)->first();
    }

    /**
     * @param  string|list<string>  $types
     * @return Collection<int, EngagementEvent> The newest ones
     */
    public function events(SentProposal $proposal, string|array $types): Collection
    {
        return $proposal->events()
            ->whereIn('type', (array) $types)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(self::SHOWN)
            ->get();
    }

    /** @return Collection<int, SentProposal> The proposals that were visited last */
    public function lastVisited(int $limit): Collection
    {
        return SentProposal::query()
            ->where('visits', '>', 0)
            ->whereNotNull('last_activity_at')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Soonest first. A meeting without a readable time comes last, for a week after it was booked.
     *
     * @return Collection<int, EngagementEvent>
     */
    public function meetingsFrom(DateTimeInterface $from, int $limit): Collection
    {
        return EngagementEvent::query()
            ->with('sentProposal')
            ->where('type', EngagementEvent::MEETING_BOOKED)
            ->where(fn (Builder $time) => $time
                ->where('booking_starts_at', '>=', $from)
                ->orWhere(fn (Builder $unknown) => $unknown
                    ->whereNull('booking_starts_at')
                    ->where('occurred_at', '>=', now()->subWeek())))
            ->orderBy('booking_starts_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function countFailedSendings(): int
    {
        return $this->failed()->count();
    }

    /** @return Collection<int, SentProposal> Oldest first */
    public function failedSendings(int $limit): Collection
    {
        return $this->failed()->orderBy('id')->limit($limit)->get();
    }

    /** @return Collection<int, SentProposal> High interest, seen lately, and no meeting yet; hottest first */
    public function toCall(DateTimeInterface $seenSince, int $limit): Collection
    {
        return SentProposal::query()
            ->where('intent_level', IntentLevel::High)
            ->where('bookings', 0)
            ->where('last_activity_at', '>=', $seenSince)
            ->orderByDesc('intent_score')
            ->orderByDesc('last_activity_at')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, SentProposal> Sent between the two times and never opened; oldest first */
    public function neverOpened(DateTimeInterface $sentFrom, DateTimeInterface $sentUntil, int $limit): Collection
    {
        return SentProposal::query()
            ->with('latestVersion')
            ->where('visits', 0)
            ->whereDoesntHave('events')
            ->whereHas('latestVersion', fn (Builder $version) => $version->whereBetween('sent_at', [$sentFrom, $sentUntil]))
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /** @return Builder<SentProposal> */
    private function failed(): Builder
    {
        return SentProposal::query()->whereNotNull('failure_reason');
    }
}
