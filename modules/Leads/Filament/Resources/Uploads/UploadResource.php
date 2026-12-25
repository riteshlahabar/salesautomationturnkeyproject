<?php

namespace Modules\Leads\Filament\Resources\Uploads;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Filament\Resources\Uploads\Pages\ListUploadRows;
use Modules\Leads\Filament\Resources\Uploads\Pages\ListUploads;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Repositories\LeadImportRepository;

/**
 * Belongs to the businesses menu: who may use that list may upload to it.
 */
class UploadResource extends MenuResource
{
    protected static ?string $model = LeadImportBatch::class;

    protected static ?string $slug = 'uploads';

    protected static ?string $modelLabel = 'upload';

    protected static ?string $recordTitleAttribute = 'file_name';

    public static function menu(): Menu
    {
        return Menu::Businesses;
    }

    public static function getNavigationLabel(): string
    {
        return 'Uploads';
    }

    public static function getNavigationParentItem(): ?string
    {
        return self::menu()->label();
    }

    public static function getPluralModelLabel(): string
    {
        return 'uploads';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll(fn (LeadImportRepository $uploads): ?string => $uploads->hasRunning() ? '5s' : null)
            ->recordUrl(fn (LeadImportBatch $record): string => self::getUrl('rows', ['record' => $record]))
            ->filters([SelectFilter::make('status')->options(ImportStatus::class)])
            ->columns([
                TextColumn::make('created_at')->label('Time')->dateTime()->sortable(),
                TextColumn::make('file_name')->label('File')->searchable()->sortable()->wrap(),
                TextColumn::make('uploader.name')->label('Uploaded by')->placeholder('-')->sortable()->wrap(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('total_count')->label('Rows')->sortable(),
                TextColumn::make('added_count')->label('Added')->sortable(),
                TextColumn::make('duplicate_count')->label('Duplicate')->sortable(),
                TextColumn::make('review_count')->label('To review')->sortable(),
                TextColumn::make('invalid_count')->label('Wrong')->sortable(),
                TextColumn::make('failure_reason')->label('Problem')->limit(150)->placeholder('-')->wrap(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUploads::route('/'),
            'rows' => ListUploadRows::route('/{record}'),
        ];
    }
}
