<?php

namespace Modules\Leads\Filament\Resources\Businesses;

use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;
use Modules\Leads\Support\BusinessFields;
use Modules\Leads\Validation\BusinessRules;

/**
 * The 13 fields, with the same rules and messages as the Excel upload.
 */
final class BusinessForm
{
    /**
     * @return list<TextInput>
     */
    public static function fields(): array
    {
        $rules = BusinessRules::rules();

        return array_map(fn (string $field): TextInput => TextInput::make($field)
            ->label(BusinessFields::LABELS[$field])
            ->markAsRequired(in_array($field, BusinessFields::REQUIRED, true))
            ->trim()
            ->rules($rules[$field])
            ->validationMessages(self::messages($field)), BusinessFields::keys());
    }

    /**
     * @return array<string, string> rule => message
     */
    private static function messages(string $field): array
    {
        $messages = [];

        foreach (BusinessRules::messages() as $key => $message) {
            if (Str::before($key, '.') === $field) {
                $messages[Str::after($key, '.')] = $message;
            }
        }

        return $messages;
    }
}
