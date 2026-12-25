<?php

namespace Modules\Audit\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Audit\Models\HistoryBuilder;

/**
 * For records that are history: they are never deleted, and only their open fields can still change.
 */
trait KeepsHistory
{
    public static function bootKeepsHistory(): void
    {
        static::updating(function (Model $record): void {
            if (array_diff(array_keys($record->getDirty()), $record->openFields()) !== []) {
                throw new LogicException('History can only be added to.');
            }
        });

        static::deleting(fn () => throw new LogicException('History can only be added to.'));
    }

    /**
     * @return HistoryBuilder<static>
     */
    public function newEloquentBuilder($query): HistoryBuilder
    {
        return new HistoryBuilder($query);
    }

    /**
     * @return array<int, string> Fields that can still be filled or changed now
     */
    protected function openFields(): array
    {
        return [];
    }
}
