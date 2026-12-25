<?php

namespace Modules\Shared\Filament\Concerns;

use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Exceptions\ActionRefused;

/**
 * Create and edit pages: show a refused change as a message and keep the form open.
 */
trait StopsWhenRefused
{
    /**
     * @param  Closure(): Model  $save
     */
    protected function saveOrStop(Closure $save): Model
    {
        try {
            return $save();
        } catch (ActionRefused $refused) {
            Notification::make()->title($refused->getMessage())->danger()->persistent()->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
