<?php

namespace Modules\Access\Filament\Resources\Users;

use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Actions\DeleteUser;
use Modules\Access\Actions\SetUserActive;
use Modules\Access\Filament\Resources\Users\Pages\CreateUser;
use Modules\Access\Filament\Resources\Users\Pages\EditUser;
use Modules\Access\Filament\Resources\Users\Pages\ListUsers;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Access\Models\User;
use Modules\Access\Repositories\RoleRepository;
use Modules\Access\Rules\UserRules;
use Modules\Shared\Filament\ActiveToggle;
use Modules\Shared\Filament\RowActions;

class UserResource extends MenuResource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function menu(): Menu
    {
        return Menu::Users;
    }

    public static function form(Schema $schema): Schema
    {
        $rules = fn (string $field): Closure => fn (?User $record): array => UserRules::for(Filament::auth()->user(), $record)[$field];

        return $schema->components([
            TextInput::make('name')->required()->rules($rules('name')),
            TextInput::make('email')->type('email')->required()->rules($rules('email'))->autocomplete('off'),
            TextInput::make('password')
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (string $operation): string => $operation === 'create'
                    ? '10 or more characters, with letters and numbers.'
                    : 'Leave empty to keep the present password.')
                ->rules(UserRules::password()),
            Select::make('role_id')
                ->label('Role')
                ->options(fn (?User $record): array => app(RoleRepository::class)
                    ->assignableBy(Filament::auth()->user(), $record?->role_id)
                    ->pluck('name', 'id')
                    ->all())
                ->required()
                ->rules($rules('role_id')),
            Toggle::make('is_active')->label('Active')->default(true)->rules($rules('is_active')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('role.name')->label('Role')->searchable()->sortable(),
                ActiveToggle::make(fn (User $user, bool $active) => app(SetUserActive::class)->handle(Filament::auth()->user(), $user, $active)),
            ])
            ->recordActions(RowActions::make(fn (User $user) => app(DeleteUser::class)->handle(Filament::auth()->user(), $user)));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
