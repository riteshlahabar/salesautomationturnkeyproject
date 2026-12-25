<?php

namespace Modules\Leads\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Leads\Data\ListOptions;

/**
 * Sorts by known columns only, so a column name from the browser is never trusted.
 */
trait SortedPages
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $sortable
     * @return LengthAwarePaginator<int, TModel>
     */
    private function page(Builder $query, ListOptions $options, array $sortable, string $defaultSort, bool $defaultDescending = false): LengthAwarePaginator
    {
        $isKnown = in_array($options->sort, $sortable, true);
        $descending = $isKnown ? $options->descending : $defaultDescending;
        $direction = $descending ? 'desc' : 'asc';

        return $query
            ->orderBy($isKnown ? $options->sort : $defaultSort, $direction)
            ->orderBy('id', $direction)
            ->paginate($options->perPage, page: $options->page);
    }

    private function containing(string $text): string
    {
        return '%'.addcslashes($text, '\\%_').'%';
    }
}
