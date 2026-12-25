<?php

namespace Modules\Solution\Filament\Resources\Solutions;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Shared\Support\Money;
use Modules\Solution\Enums\Complexity;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Filament\Resources\Solutions\Pages\EditCostSettings;
use Modules\Solution\Filament\Resources\Solutions\Pages\ListSolutions;
use Modules\Solution\Filament\Resources\Solutions\Pages\ViewSolution;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\SolutionRepository;

/** Every version of every solution. The system makes them, so there is no add, edit, delete or import. */
class SolutionResource extends MenuResource
{
    protected static ?string $model = Solution::class;

    protected static ?string $slug = 'solutions';

    public static function menu(): Menu
    {
        return Menu::Solutions;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Solution $record): string => self::getUrl('view', ['solution' => $record->id]))
            ->filters([
                SelectFilter::make('status')->options(SolutionStatus::class),
                SelectFilter::make('complexity')->options(Complexity::class),
            ])
            ->columns([
                TextColumn::make('business.business_name')->label('Business name')->searchable()->sortable()->wrap(),
                TextColumn::make('title')->placeholder('-')->searchable()->sortable()->wrap(),
                TextColumn::make('version')->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                // Not sortable: the words would come in alphabetical order.
                TextColumn::make('complexity')->placeholder('-'),
                TextColumn::make('currentPrice.price_paise')
                    ->label('Price')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->placeholder('-')
                    ->alignEnd()
                    ->sortable(query: fn (Builder $query, string $direction, SolutionRepository $solutions) => $solutions->sortByPrice($query, $direction)),
                TextColumn::make('created_at')->label('Started on')->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSolutions::route('/'),
            'cost-settings' => EditCostSettings::route('/cost-settings'),
            'view' => ViewSolution::route('/{solution}'),
        ];
    }
}
