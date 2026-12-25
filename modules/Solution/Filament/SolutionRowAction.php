<?php

namespace Modules\Solution\Filament;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Models\Business;
use Modules\Solution\Filament\Resources\Solutions\SolutionResource;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\SolutionRepository;

/** Opens the newest solution of a business from the businesses list. */
class SolutionRowAction implements BusinessRowAction
{
    public function make(): Action
    {
        return Action::make('solution')
            ->iconButton()
            ->tooltip('Solution')
            ->icon(Heroicon::OutlinedRectangleStack)
            ->authorize(fn (): bool => Gate::allows('viewAny', Solution::class))
            // Looked up on the click, not for every row of the list.
            ->action(function (Business $record, Action $action, SolutionRepository $solutions): void {
                $solution = $solutions->latestFor($record->id);

                if ($solution === null) {
                    Notification::make()
                        ->title('There is no solution for this business yet.')
                        ->body('It is made by itself when the research score is high enough.')
                        ->info()
                        ->send();

                    return;
                }

                $action->redirect(SolutionResource::getUrl('view', ['solution' => $solution->id]));
            });
    }
}
