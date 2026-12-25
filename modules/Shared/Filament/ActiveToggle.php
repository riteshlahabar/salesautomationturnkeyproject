<?php

namespace Modules\Shared\Filament;

use Closure;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Actions\SetActive;
use Modules\Shared\Exceptions\ActionRefused;

class ActiveToggle
{
    /**
     * @param  (Closure(Model, bool): void)|null  $switch
     */
    public static function make(?Closure $switch = null): ToggleColumn
    {
        $switch ??= fn (Model $record, bool $active) => app(SetActive::class)->handle($record, $active);

        return ToggleColumn::make('is_active')
            ->label('Active')
            ->sortable()
            ->authorize('update')
            ->updateStateUsing(function (Model $record, mixed $state) use ($switch): bool|array {
                try {
                    $switch($record, (bool) $state);

                    return (bool) $state;
                } catch (ActionRefused $refused) {
                    Notification::make()->title($refused->getMessage())->danger()->send();

                    return ['error' => $refused->getMessage()];
                }
            });
    }
}
