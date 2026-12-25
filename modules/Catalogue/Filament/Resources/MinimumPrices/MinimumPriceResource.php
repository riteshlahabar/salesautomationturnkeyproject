<?php

namespace Modules\Catalogue\Filament\Resources\MinimumPrices;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\CreateMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\EditMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\ListMinimumPrices;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Rules\CatalogueRules;
use Modules\Shared\Filament\ActiveToggle;
use Modules\Shared\Filament\RowActions;
use Modules\Shared\Support\Money;

class MinimumPriceResource extends MenuResource
{
    protected static ?string $model = MinimumPrice::class;

    protected static ?string $recordTitleAttribute = 'solution';

    public static function menu(): Menu
    {
        return Menu::MinimumPrices;
    }

    public static function form(Schema $schema): Schema
    {
        $rules = fn (string $field): Closure => fn (?MinimumPrice $record): array => CatalogueRules::minimumPrice($record)[$field];

        return $schema->components([
            TextInput::make('solution')->required()->rules($rules('solution')),
            TextInput::make('minimum_price')->prefix('₹')->inputMode('decimal')->required()->rules($rules('minimum_price')),
            Toggle::make('is_active')->label('Active')->default(true)->rules($rules('is_active')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('solution')
            ->columns([
                TextColumn::make('solution')->searchable()->sortable()->wrap(),
                TextColumn::make('minimum_price_paise')
                    ->label('Minimum price')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->sortable(),
                ActiveToggle::make(),
            ])
            ->recordActions(RowActions::make());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMinimumPrices::route('/'),
            'create' => CreateMinimumPrice::route('/create'),
            'edit' => EditMinimumPrice::route('/{record}/edit'),
        ];
    }
}
