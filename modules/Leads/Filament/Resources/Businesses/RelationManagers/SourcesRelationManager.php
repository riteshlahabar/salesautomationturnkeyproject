<?php

namespace Modules\Leads\Filament\Resources\Businesses\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Leads\Filament\Resources\Uploads\UploadResource;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportRow;
use Modules\Shared\Support\DisplayTime;

/**
 * Where a business came from: its first upload, and every later row that was the same business. Read only.
 *
 * @method Business getOwnerRecord()
 */
class SourcesRelationManager extends RelationManager
{
    protected static string $relationship = 'duplicateRows';

    protected static ?string $title = 'Sources';

    protected static bool $isLazy = false;

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->description($this->firstSource())
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No other upload had this business')
            ->columns([
                TextColumn::make('batch.created_at')->label('Uploaded on')->dateTime()->sortable(),
                TextColumn::make('batch.file_name')
                    ->label('File')
                    ->url(fn (LeadImportRow $record): string => UploadResource::getUrl('rows', ['record' => $record->lead_import_batch_id]))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('row_number')->label('Row')->sortable(),
                TextColumn::make('reasons')
                    ->label('Why it is the same')
                    ->state(fn (LeadImportRow $record): array => array_values($record->reasons))
                    ->listWithLineBreaks()
                    ->wrap(),
            ]);
    }

    private function firstSource(): string
    {
        $business = $this->getOwnerRecord();
        $addedOn = DisplayTime::format($business->created_at);

        return $business->sourceUpload === null
            ? "Added on {$addedOn}, not from a known upload. Later uploads that had this business:"
            : "Added on {$addedOn} from {$business->sourceUpload->file_name}, row {$business->source_row_number}. Later uploads that had this business:";
    }
}
