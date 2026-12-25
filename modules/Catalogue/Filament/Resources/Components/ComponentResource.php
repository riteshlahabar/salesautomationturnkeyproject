<?php

namespace Modules\Catalogue\Filament\Resources\Components;

use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Filament\Resources\Components\Pages\CreateComponent;
use Modules\Catalogue\Filament\Resources\Components\Pages\EditComponent;
use Modules\Catalogue\Filament\Resources\Components\Pages\ListComponents;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Rules\CatalogueRules;
use Modules\Shared\Filament\ActiveToggle;
use Modules\Shared\Filament\RowActions;

class ComponentResource extends MenuResource
{
    protected static ?string $model = Component::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function menu(): Menu
    {
        return Menu::Components;
    }

    public static function form(Schema $schema): Schema
    {
        $rules = fn (string $field): Closure => fn (?Component $record): array => CatalogueRules::component($record)[$field];

        return $schema->components([
            TextInput::make('name')->required()->rules($rules('name')),
            Select::make('readiness')->options(Readiness::class)->required()->rules($rules('readiness')),
            Textarea::make('capabilities')->rows(4)->rules($rules('capabilities')),
            Textarea::make('limitations')->rows(4)->rules($rules('limitations')),
            Toggle::make('is_active')->label('Active')->default(true)->rules($rules('is_active')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->wrap(),
                TextColumn::make('readiness')->sortable(),
                TextColumn::make('capabilities')->searchable()->sortable()->limit(100)->wrap(),
                TextColumn::make('limitations')->searchable()->sortable()->limit(100)->wrap(),
                ActiveToggle::make(),
            ])
            ->recordActions(RowActions::make());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComponents::route('/'),
            'create' => CreateComponent::route('/create'),
            'edit' => EditComponent::route('/{record}/edit'),
        ];
    }
}
