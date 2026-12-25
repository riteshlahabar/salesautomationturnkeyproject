<?php

namespace Modules\Solution\Filament\Resources\Solutions\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Shared\Filament\ExportSheetAction;
use Modules\Solution\Filament\Resources\Solutions\SolutionResource;
use Modules\Solution\Sheets\SolutionSheet;

class ListSolutions extends ListRecords
{
    protected static string $resource = SolutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cost_settings')
                ->label('Cost settings')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->authorize(fn (): bool => EditCostSettings::canAccess())
                ->url(fn (): string => SolutionResource::getUrl('cost-settings')),
            ExportSheetAction::make(new SolutionSheet),
        ];
    }
}
