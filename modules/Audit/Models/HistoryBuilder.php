<?php

namespace Modules\Audit\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Refuses to change or delete many records at once. A single record is checked by KeepsHistory.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class HistoryBuilder extends Builder
{
    public function update(array $values): int
    {
        // Only a saved record that saves itself comes here with a model that exists.
        return $this->getModel()->exists ? parent::update($values) : $this->refuse();
    }

    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        $this->refuse();
    }

    public function increment($column, $amount = 1, array $extra = []): never
    {
        $this->refuse();
    }

    public function decrement($column, $amount = 1, array $extra = []): never
    {
        $this->refuse();
    }

    public function delete(): never
    {
        $this->refuse();
    }

    public function forceDelete(): never
    {
        $this->refuse();
    }

    public function truncate(): never
    {
        $this->refuse();
    }

    private function refuse(): never
    {
        throw new LogicException('History can only be added to.');
    }
}
