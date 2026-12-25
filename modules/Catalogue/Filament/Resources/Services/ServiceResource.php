<?php

namespace Modules\Catalogue\Filament\Resources\Services;

use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Catalogue\Filament\Resources\Services\Pages\CreateService;
use Modules\Catalogue\Filament\Resources\Services\Pages\EditService;
use Modules\Catalogue\Filament\Resources\Services\Pages\ListServices;
use Modules\Catalogue\Models\Service;
use Modules\Catalogue\Rules\CatalogueRules;
use Modules\Shared\Filament\ActiveToggle;
use Modules\Shared\Filament\RowActions;

class ServiceResource extends MenuResource
{
    protected static ?string $model = Service::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function menu(): Menu
    {
        return Menu::Services;
    }

    public static function form(Schema $schema): Schema
    {
        $rules = fn (string $field): Closure => fn (?Service $record): array => CatalogueRules::service($record)[$field];

        return $schema->components([
            TextInput::make('name')->required()->rules($rules('name'))->columnSpanFull(),
            Textarea::make('description')->rows(4)->rules($rules('description'))->columnSpanFull(),
            Toggle::make('is_active')->label('Active')->default(true)->rules($rules('is_active')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->wrap(),
                TextColumn::make('description')->searchable()->sortable()->limit(120)->wrap(),
                ActiveToggle::make(),
            ])
            ->recordActions(RowActions::make());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
