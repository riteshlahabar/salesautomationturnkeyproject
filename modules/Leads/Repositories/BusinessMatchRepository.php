<?php

namespace Modules\Leads\Repositories;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Modules\Leads\Models\Business;
use stdClass;

/**
 * Reads the stored businesses that new rows could be the same as.
 */
class BusinessMatchRepository
{
    private const array COLUMNS = [
        'id', 'business_name', 'mobile', 'email', 'website_domain', 'name_key', 'name_block', 'city_key',
    ];

    /**
     * Same mobile, website or email as any of the given rows.
     *
     * @param  list<array<string, string|null>>  $rows  mobile, email and the match keys
     * @return Collection<int, stdClass>
     */
    public function certain(array $rows, ?int $exceptId = null): Collection
    {
        return Business::query()->toBase()
            ->select(self::COLUMNS)
            ->where(function (Builder $query) use ($rows): void {
                foreach (['mobile', 'website_domain', 'email'] as $column) {
                    $query->orWhereIn($column, $this->values($rows, $column));
                }
            })
            ->when($exceptId !== null, fn (Builder $query) => $query->where('id', '!=', $exceptId))
            ->get();
    }

    /**
     * Same city and same first letters of the name as any of the given rows.
     *
     * @param  list<array<string, string|null>>  $rows
     * @return Collection<int, stdClass>
     */
    public function nearby(array $rows): Collection
    {
        return Business::query()->toBase()
            ->select(self::COLUMNS)
            ->whereIn('city_key', $this->values($rows, 'city_key'))
            ->whereIn('name_block', $this->values($rows, 'name_block'))
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<string>  $mobiles
     * @return array<string, int> mobile => business id
     */
    public function idsByMobile(array $mobiles): array
    {
        return Business::query()->whereIn('mobile', $mobiles)->pluck('id', 'mobile')->all();
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return list<string>
     */
    private function values(array $rows, string $column): array
    {
        return array_values(array_unique(array_filter(
            array_column($rows, $column),
            fn (?string $value): bool => $value !== null,
        )));
    }
}
