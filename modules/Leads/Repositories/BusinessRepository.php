<?php

namespace Modules\Leads\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Leads\Data\BusinessFilter;
use Modules\Leads\Data\ListOptions;
use Modules\Leads\Models\Business;
use Modules\Leads\Support\BusinessCode;

class BusinessRepository
{
    use SortedPages;

    public const array SORTABLE = [
        'business_name', 'contact_person', 'mobile', 'email', 'business_type',
        'city_village', 'district', 'state', 'pincode', 'is_active', 'created_at',
    ];

    private const array SEARCHED = ['business_name', 'contact_person', 'mobile', 'email', 'website'];

    /**
     * Newest first, unless a sort is asked for.
     *
     * @return LengthAwarePaginator<int, Business>
     */
    public function paginate(BusinessFilter $filter = new BusinessFilter, ListOptions $options = new ListOptions): LengthAwarePaginator
    {
        return $this->page($this->query($filter), $options, self::SORTABLE, 'created_at', true);
    }

    /**
     * For an export, or a table that pages by itself.
     *
     * @return Builder<Business>
     */
    public function query(BusinessFilter $filter = new BusinessFilter): Builder
    {
        return $this->narrow(Business::query(), $filter);
    }

    /**
     * @param  Builder<Business>  $query
     * @return Builder<Business>
     */
    public function narrow(Builder $query, BusinessFilter $filter): Builder
    {
        foreach (['business_type' => $filter->businessType, 'city_village' => $filter->city, 'state' => $filter->state] as $column => $value) {
            if (filled($value)) {
                $query->whereLike($column, addcslashes($value, '\\%_'));
            }
        }

        if (filled($filter->search)) {
            $search = trim($filter->search);
            $id = BusinessCode::idIn($search);

            $query->where(fn (Builder $query) => $query
                ->whereAny(self::SEARCHED, 'ilike', $this->containing($search))
                ->when($id !== null, fn (Builder $query) => $query->orWhere('id', $id)));
        }

        return $query->when($filter->isActive !== null, fn (Builder $query) => $query->where('is_active', $filter->isActive));
    }

    /** @return list<int> */
    public function idsFromUpload(int $batchId): array
    {
        return Business::query()->where('source_upload_id', $batchId)->orderBy('id')->pluck('id')->all();
    }

    /**
     * What a list can be filtered on. "Pune" and "pune" are one choice.
     *
     * @param  'business_type'|'city_village'|'state'  $column
     * @return array<string, string>
     */
    public function choices(string $column): array
    {
        return Business::query()
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->unique(fn (string $value): string => mb_strtolower($value))
            ->mapWithKeys(fn (string $value): array => [$value => $value])
            ->all();
    }
}
