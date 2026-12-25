<?php

namespace Modules\Shared\Filament;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Actions\DeleteRecord;
use Modules\Shared\Exceptions\ActionRefused;

class RowActions
{
    /**
     * @param  (Closure(Model): void)|null  $delete
     * @return list<Action>
     */
    public static function make(?Closure $delete = null): array
    {
        $delete ??= fn (Model $record) => app(DeleteRecord::class)->handle($record);

        return [
            EditAction::make()->iconButton()->tooltip('Edit'),
            DeleteAction::make()->iconButton()->tooltip('Delete')
                ->action(function (DeleteAction $action, Model $record) use ($delete): void {
                    try {
                        $delete($record);
                    } catch (ActionRefused $refused) {
                        Notification::make()->title($refused->getMessage())->danger()->persistent()->send();
                        $action->cancel();
                    }

                    $action->success();
                }),
        ];
    }
}
