<?php

namespace Modules\Audit\Filament\Resources\AuditLogs;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Audit\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Support\AuditValues;

class AuditLogResource extends MenuResource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'audit-log';

    public static function menu(): Menu
    {
        return Menu::AuditLog;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Time')->dateTime()->sortable(),
                TextColumn::make('user_name')->label('User')->placeholder('System')->searchable()->sortable()->wrap(),
                TextColumn::make('action')->sortable(),
                TextColumn::make('record_name')
                    ->label('Record')
                    ->description(fn (AuditLog $record): ?string => $record->record_type, position: 'above')
                    ->searchable(['record_name', 'record_type'])
                    ->sortable()
                    ->wrap(),
                self::values('old_values', 'Old values'),
                self::values('new_values', 'New values'),
                TextColumn::make('ip_address')->label('IP address')->searchable()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLogs::route('/')];
    }

    private static function values(string $column, string $label): TextColumn
    {
        return TextColumn::make($column)
            ->label($label)
            ->state(fn (AuditLog $record): string => AuditValues::text($record->getAttribute($column)))
            ->limit(200)
            ->tooltip(fn (AuditLog $record): ?string => mb_strlen($text = AuditValues::text($record->getAttribute($column))) > 200 ? $text : null)
            ->wrap();
    }
}
