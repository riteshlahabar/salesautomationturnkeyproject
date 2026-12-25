<?php

namespace Modules\Leads\Filament\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Create and edit pages: puts a message of the action, such as a duplicate mobile, under its own field.
 */
trait ShowsFieldMessages
{
    /**
     * @param  Closure(): Model  $save
     */
    protected function saveOrStop(Closure $save): Model
    {
        try {
            return parent::saveOrStop($save);
        } catch (ValidationException $wrong) {
            $this->dispatch('form-validation-error', livewireId: $this->getId());

            throw ValidationException::withMessages(
                Arr::prependKeysWith($wrong->errors(), $this->form->getStatePath().'.'),
            );
        }
    }
}
