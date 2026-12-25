<?php

namespace Modules\Leads\Filament\Resources\Businesses;

use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Modules\Leads\Data\BusinessFilter;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Repositories\BusinessRepository;

final class BusinessFilters
{
    /**
     * @return list<SelectFilter>
     */
    public static function make(): array
    {
        return [
            SelectFilter::make('status')->options(BusinessStatus::class),
            self::select('business_type', 'Business type', fn (string $value) => new BusinessFilter(businessType: $value)),
            self::select('city_village', 'City/Village', fn (string $value) => new BusinessFilter(city: $value)),
            self::select('state', 'State', fn (string $value) => new BusinessFilter(state: $value)),
            TernaryFilter::make('is_active')->label('Active'),
        ];
    }

    public static function search(Builder $query, string $search): void
    {
        app(BusinessRepository::class)->narrow($query, new BusinessFilter(search: $search));
    }

    /**
     * @param  callable(string): BusinessFilter  $filter
     */
    private static function select(string $column, string $label, callable $filter): SelectFilter
    {
        return SelectFilter::make($column)
            ->label($label)
            ->searchable()
            ->options(fn (BusinessRepository $businesses): array => $businesses->choices($column))
            ->query(fn (Builder $query, array $data, BusinessRepository $businesses): Builder => is_string($data['value'] ?? null)
                ? $businesses->narrow($query, $filter($data['value']))
                : $query);
    }
}
