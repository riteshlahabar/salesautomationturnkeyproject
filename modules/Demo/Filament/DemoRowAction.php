<?php

namespace Modules\Demo\Filament;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Modules\Demo\Filament\Resources\Demos\DemoResource;
use Modules\Demo\Models\Demo;
use Modules\Demo\Repositories\DemoRepository;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Models\Business;

/** Opens the newest demo of a business from the businesses list. */
class DemoRowAction implements BusinessRowAction
{
    public function make(): Action
    {
        return Action::make('demo')
            ->iconButton()
            ->tooltip('Demo')
            ->icon(Heroicon::OutlinedComputerDesktop)
            ->authorize(fn (): bool => Gate::allows('viewAny', Demo::class))
            // Looked up on the click, so the list needs no query for each row.
            ->action(function (Action $action, Business $record, DemoRepository $demos): void {
                $demo = $demos->newestOfBusiness($record->id);

                if ($demo === null) {
                    Notification::make()
                        ->title('This business has no demo yet.')
                        ->body('It is made by itself when the solution and its price are ready.')
                        ->info()
                        ->send();

                    return;
                }

                $action->redirect(DemoResource::getUrl('view', ['demo' => $demo->id]));
            });
    }
}
