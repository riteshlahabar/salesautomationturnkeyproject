<?php

namespace Modules\Shared\Filament;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Sheets\ExportSheet;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Sheets\SheetFormat;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportSheetAction
{
    public static function make(SheetExport $sheet): ActionGroup
    {
        return ActionGroup::make(array_map(
            fn (SheetFormat $format): Action => self::format($sheet, $format),
            SheetFormat::cases(),
        ))
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->button();
    }

    private static function format(SheetExport $sheet, SheetFormat $format): Action
    {
        return Action::make('export_'.$format->value)
            ->label($format->label())
            ->authorize(fn (ListRecords|ManageRelatedRecords $livewire): bool => $livewire::getResource()::canViewAny())
            ->action(function (ListRecords|ManageRelatedRecords $livewire) use ($sheet, $format): ?StreamedResponse {
                try {
                    return app(ExportSheet::class)->handle($sheet, $format, $livewire->getTableQueryForExport());
                } catch (ActionRefused $refused) {
                    Notification::make()->title($refused->getMessage())->danger()->persistent()->send();

                    return null;
                }
            });
    }
}
