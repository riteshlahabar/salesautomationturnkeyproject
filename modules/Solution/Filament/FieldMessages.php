<?php

namespace Modules\Solution\Filament;

use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** Puts the messages of an action, such as a price below the minimum, under the fields of its form. */
final class FieldMessages
{
    public static function under(Schema $form, ValidationException $wrong): ValidationException
    {
        $page = $form->getLivewire();
        // Makes the page scroll to the first wrong field.
        $page->dispatch('form-validation-error', livewireId: $page->getId());

        return ValidationException::withMessages(Arr::prependKeysWith($wrong->errors(), $form->getStatePath().'.'));
    }
}
