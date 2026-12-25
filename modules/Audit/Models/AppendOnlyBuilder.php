<?php

namespace Modules\Audit\Models;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * @extends Builder<AuditLog>
 */
class AppendOnlyBuilder extends Builder
{
    public function update(array $values): never
    {
        $this->refuse();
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

    private function refuse(): never
    {
        throw new LogicException('The audit log can only be added to.');
    }
}
