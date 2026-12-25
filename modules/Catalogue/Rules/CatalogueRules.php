<?php

namespace Modules\Catalogue\Rules;

use Illuminate\Validation\Rule;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use Modules\Shared\Rules\RupeeAmount;
use Modules\Shared\Rules\UniqueText;

/**
 * One set of rules for each form and its import.
 */
final class CatalogueRules
{
    private const array LONG_TEXT = ['nullable', 'string', 'max:5000'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function service(?Service $record): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:150', new UniqueText(Service::class, 'name', $record)],
            'description' => self::LONG_TEXT,
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function component(?Component $record): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:150', new UniqueText(Component::class, 'name', $record)],
            'readiness' => ['bail', 'required', Rule::enum(Readiness::class)],
            'capabilities' => self::LONG_TEXT,
            'limitations' => self::LONG_TEXT,
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function minimumPrice(?MinimumPrice $record): array
    {
        return [
            'solution' => ['bail', 'required', 'string', 'max:150', new UniqueText(MinimumPrice::class, 'solution', $record)],
            'minimum_price' => ['bail', 'required', new RupeeAmount],
            'is_active' => ['boolean'],
        ];
    }
}
