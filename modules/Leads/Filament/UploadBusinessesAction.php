<?php

namespace Modules\Leads\Filament;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Leads\Actions\MakeSampleFile;
use Modules\Leads\Actions\StartUpload;
use Modules\Leads\Filament\Resources\Uploads\UploadResource;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Support\BusinessFields;
use Modules\Leads\Validation\RealSheetFile;
use Modules\Shared\Filament\TemporaryUpload;
use Modules\Shared\Sheets\SheetLimits;

class UploadBusinessesAction
{
    public static function make(): Action
    {
        return Action::make('upload')
            ->label('Upload')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->authorize(fn (): bool => Gate::allows('create', LeadImportBatch::class))
            ->modalHeading('Upload businesses')
            ->modalDescription(self::help())
            ->modalSubmitActionLabel('Upload')
            ->extraModalFooterActions([self::sample()])
            ->schema([
                FileUpload::make('file')
                    ->label('File')
                    ->required()
                    ->maxSize(SheetLimits::MAX_KILOBYTES)
                    ->rule(new RealSheetFile)
                    ->validationMessages(['required' => 'Choose a file.'])
                    ->storeFiles(false),
            ])
            ->action(fn (array $data) => self::upload($data['file']));
    }

    private static function sample(): Action
    {
        return Action::make('sample')
            ->label('Sample file')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->authorize(fn (): bool => Gate::allows('create', LeadImportBatch::class))
            ->action(fn (MakeSampleFile $sample) => $sample->handle());
    }

    private static function upload(TemporaryUploadedFile $file): void
    {
        try {
            $batch = app(StartUpload::class)->handle(
                Filament::auth()->user(),
                $file->getRealPath(),
                $file->getClientOriginalName(),
            );
        } finally {
            TemporaryUpload::remove($file);
        }

        Notification::make()
            ->title('The file is being read. The result shows in Uploads.')
            ->success()
            ->actions([
                Action::make('open')->label('Open')->button()->url(UploadResource::getUrl('rows', ['record' => $batch])),
            ])
            ->send();
    }

    private static function help(): string
    {
        return implode(' ', [
            'CSV, XLSX or XLS, up to '.config('leads.max_upload_rows').' rows and '.(SheetLimits::MAX_KILOBYTES / 1024).' MB.',
            'Columns: '.implode(', ', BusinessFields::headings()).'.',
            'Duplicates and wrong rows are kept with their reason. AI research starts for every business that is added.',
        ]);
    }
}
