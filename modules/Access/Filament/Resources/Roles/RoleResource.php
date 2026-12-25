<?php

namespace Modules\Access\Filament\Resources\Roles;

use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Actions\DeleteRole;
use Modules\Access\Actions\SetRoleActive;
use Modules\Access\Filament\Resources\Roles\Pages\CreateRole;
use Modules\Access\Filament\Resources\Roles\Pages\EditRole;
use Modules\Access\Filament\Resources\Roles\Pages\ListRoles;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Access\Models\Role;
use Modules\Access\Rules\RoleRules;
use Modules\Shared\Filament\ActiveToggle;
use Modules\Shared\Filament\RowActions;

class RoleResource extends MenuResource
{
    protected static ?string $model = Role::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function menu(): Menu
    {
        return Menu::Roles;
    }

    public static function form(Schema $schema): Schema
    {
        $rules = fn (string $field): Closure => fn (?Role $record): array => RoleRules::for(Filament::auth()->user(), $record)[$field];

        return $schema->components([
            TextInput::make('name')->required()->rules($rules('name')),
            CheckboxList::make('menus')
                ->label('Menus allowed')
                ->options(fn (): array => self::menuOptions())
                ->required()
                ->rules($rules('menus')),
            Toggle::make('is_active')->label('Active')->default(true)->rules($rules('is_active')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('menus')
                    ->label('Menus allowed')
                    ->state(fn (Role $record): string => implode(', ', $record->menuLabels()))
                    ->sortable()
                    ->wrap(),
                ActiveToggle::make(fn (Role $role, bool $active) => app(SetRoleActive::class)->handle(Filament::auth()->user(), $role, $active)),
            ])
            ->recordActions(RowActions::make(fn (Role $role) => app(DeleteRole::class)->handle(Filament::auth()->user(), $role)));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function menuOptions(): array
    {
        $options = [];

        foreach (Menu::cases() as $menu) {
            if (Filament::auth()->user()->canUseMenu($menu)) {
                $options[$menu->value] = $menu->label();
            }
        }

        return $options;
    }
}
