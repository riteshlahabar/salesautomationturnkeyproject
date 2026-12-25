<?php

namespace Modules\Leads\Filament\Resources\Uploads\Pages;

use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Filament\Resources\Businesses\BusinessResource;
use Modules\Leads\Filament\Resources\Uploads\ReviewActions;
use Modules\Leads\Filament\Resources\Uploads\UploadResource;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Sheets\UploadRowSheet;
use Modules\Leads\Support\BusinessFields;
use Modules\Shared\Filament\ExportSheetAction;

/**
 * The rows of one upload that were not added straight away.
 *
 * @method LeadImportBatch getRecord()
 */
class ListUploadRows extends ManageRelatedRecords
{
    /** Shown straight away; the other fields can be switched on. */
    private const array MAIN_COLUMNS = ['business_name', 'mobile', 'city_village'];

    protected static string $resource = UploadResource::class;

    protected static string $relationship = 'rows';

    protected static ?string $breadcrumb = 'Rows';

    public function getTitle(): string
    {
        return $this->getRecord()->file_name;
    }

    public function getSubheading(): string
    {
        $upload = $this->getRecord()->refresh();

        return implode(' ', array_filter([
            "{$upload->status->getLabel()}: {$upload->total_count} rows, {$upload->added_count} added,",
            "{$upload->duplicate_count} duplicate, {$upload->review_count} to review, {$upload->invalid_count} wrong.",
            'Rows that were added straight away are in Businesses, not here.',
            $upload->failure_reason,
        ]));
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('row_number')
            ->poll(fn (): ?string => $this->getRecord()->status === ImportStatus::Processing ? '5s' : null)
            ->filters([SelectFilter::make('status')->label('Result')->options(ImportRowStatus::class)])
            ->columns([
                TextColumn::make('row_number')->label('Row')->sortable(),
                TextColumn::make('status')->label('Result')->badge()->sortable(),
                TextColumn::make('reasons')
                    ->label('Reason')
                    ->state(fn (LeadImportRow $record): array => array_values($record->reasons))
                    ->listWithLineBreaks()
                    ->wrap(),
                TextColumn::make('matchedBusiness.business_name')
                    ->label('Matched with')
                    ->placeholder('-')
                    ->url(fn (LeadImportRow $record): ?string => $record->matched_business_id === null
                        ? null
                        : BusinessResource::getUrl('edit', ['record' => $record->matched_business_id]))
                    ->wrap(),
                ...array_map($this->fieldColumn(...), BusinessFields::keys()),
            ])
            ->recordActions(ReviewActions::make());
    }

    protected function getHeaderActions(): array
    {
        return [ExportSheetAction::make(new UploadRowSheet)];
    }

    private function fieldColumn(string $field): TextColumn
    {
        return TextColumn::make('field_'.$field)
            ->label(BusinessFields::LABELS[$field])
            ->state(fn (LeadImportRow $record): ?string => $record->data[$field] ?? null)
            ->limit(80)
            ->wrap()
            ->toggleable(isToggledHiddenByDefault: ! in_array($field, self::MAIN_COLUMNS, true));
    }
}
