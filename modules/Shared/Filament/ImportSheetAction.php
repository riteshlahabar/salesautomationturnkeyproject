<?php

namespace Modules\Shared\Filament;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Shared\Sheets\ImportFailed;
use Modules\Shared\Sheets\ImportSheet;
use Modules\Shared\Sheets\SheetFormat;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\SheetLimits;

class ImportSheetAction
{
    public static function make(SheetImport $sheet): Action
    {
        return Action::make('import')
            ->label('Import')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->authorize(fn (ListRecords $livewire): bool => $livewire::getResource()::canCreate())
            ->modalHeading('Import '.mb_strtolower($sheet->title()))
            ->modalDescription(self::help($sheet))
            ->modalSubmitActionLabel('Import')
            ->schema([
                FileUpload::make('file')
                    ->label('File')
                    ->required()
                    ->maxSize(SheetLimits::MAX_KILOBYTES)
                    ->rule('extensions:'.implode(',', SheetFormat::extensions()))
                    ->storeFiles(false),
            ])
            ->action(fn (array $data) => self::import($sheet, $data['file']));
    }

    private static function import(SheetImport $sheet, TemporaryUploadedFile $file): void
    {
        try {
            $result = app(ImportSheet::class)->handle(
                Filament::auth()->user(),
                $sheet,
                $file->getRealPath(),
                $file->getClientOriginalName(),
            );

            Notification::make()
                ->title('Import finished')
                ->body(self::lines([$result->summary(), ...array_filter([$result->created > 0 ? $sheet->note() : null])]))
                ->success()
                ->persistent()
                ->send();
        } catch (ImportFailed $failed) {
            Notification::make()
                ->title('Nothing was imported. Correct the file and try again.')
                ->body(self::lines(self::shorten($failed->errors)))
                ->danger()
                ->persistent()
                ->send();
        } finally {
            TemporaryUpload::remove($file);
        }
    }

    private static function help(SheetImport $sheet): string
    {
        $columns = [];

        foreach ($sheet->columns() as $key => $heading) {
            $columns[] = $heading.(in_array($key, $sheet->requiredColumns(), true) ? '*' : '');
        }

        return implode(' ', array_filter([
            'CSV, XLSX or XLS, up to '.SheetLimits::MAX_ROWS.' rows and '.(SheetLimits::MAX_KILOBYTES / 1024).' MB.',
            'Columns: '.implode(', ', $columns).'.',
            $sheet->note(),
        ]));
    }

    /**
     * @param  non-empty-list<string>  $errors
     * @return list<string>
     */
    private static function shorten(array $errors): array
    {
        $hidden = count($errors) - SheetLimits::MAX_ERRORS_SHOWN;

        return $hidden > 0
            ? [...array_slice($errors, 0, SheetLimits::MAX_ERRORS_SHOWN), "And {$hidden} more."]
            : $errors;
    }

    /**
     * @param  list<string>  $lines
     */
    private static function lines(array $lines): HtmlString
    {
        return new HtmlString(implode('<br>', array_map(e(...), $lines)));
    }
}
