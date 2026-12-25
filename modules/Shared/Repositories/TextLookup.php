<?php

namespace Modules\Shared\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Finds records by a text column, ignoring upper and lower case.
 */
class TextLookup
{
    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @return TModel|null
     */
    public function find(string $model, string $column, string $value): ?Model
    {
        return $this->query($model, $column, $value)->first();
    }

    /**
     * @param  class-string<Model>  $model
     */
    public function isTaken(string $model, string $column, string $value, ?Model $except = null): bool
    {
        return $this->query($model, $column, $value)
            ->when($except?->exists, fn (Builder $query): Builder => $query->whereKeyNot($except->getKey()))
            ->exists();
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function query(string $model, string $column, string $value): Builder
    {
        return $model::query()->whereLike($column, addcslashes($value, '\\%_'));
    }
}
