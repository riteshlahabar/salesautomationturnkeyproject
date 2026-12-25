<?php

namespace Modules\Dashboard\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Dashboard\Enums\AlertKind;
use Modules\Dashboard\Models\Alert;
use Modules\Dashboard\Models\AlertRead;

class AlertRepository
{
    private const int SHOWN = 10;

    public function add(AlertKind $kind, int $proposalId, ?int $engagementEventId = null): void
    {
        Alert::query()->insertOrIgnore([
            'kind' => $kind->value,
            'unique_key' => $kind->value.':'.($engagementEventId ?? $proposalId),
            'proposal_id' => $proposalId,
            'engagement_event_id' => $engagementEventId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @return Collection<int, Alert> Unread first, then the newest; "is_read" says which is which */
    public function newestFor(int $userId): Collection
    {
        return Alert::query()
            ->with(['sentProposal', 'meeting'])
            ->withExists(['reads as is_read' => fn (Builder $reads) => $reads->where('user_id', $userId)])
            ->orderBy('is_read')
            ->orderByDesc('id')
            ->limit(self::SHOWN)
            ->get();
    }

    public function countUnread(int $userId): int
    {
        return $this->unread($userId)->count();
    }

    public function markRead(int $alertId, int $userId): void
    {
        $this->saveReads($this->unread($userId)->whereKey($alertId)->pluck('id')->all(), $userId);
    }

    /** Up to the newest one the user saw, so an alert that came in after that stays unread. */
    public function markAllRead(int $newestSeenId, int $userId): void
    {
        $this->unread($userId)->where('id', '<=', $newestSeenId)->select('id')
            ->chunkById(500, fn (Collection $alerts) => $this->saveReads($alerts->modelKeys(), $userId));
    }

    /** @param  list<int>  $alertIds */
    private function saveReads(array $alertIds, int $userId): void
    {
        AlertRead::query()->insertOrIgnore(array_map(
            fn (int $id): array => ['alert_id' => $id, 'user_id' => $userId, 'read_at' => now()],
            $alertIds,
        ));
    }

    /** @return Builder<Alert> */
    private function unread(int $userId): Builder
    {
        return Alert::query()->whereDoesntHave('reads', fn (Builder $reads) => $reads->where('user_id', $userId));
    }
}
