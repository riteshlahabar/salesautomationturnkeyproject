<?php

namespace Modules\Audit\Support;

use BackedEnum;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;
use Modules\Shared\Sheets\YesNo;
use Modules\Shared\Support\Money;

final class AuditValues
{
    public const string HIDDEN = '[hidden]';

    private const array SECRET_WORDS = ['password', 'token', 'secret', 'api_key'];

    /**
     * Makes values safe and simple before they are stored.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function clean(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            $clean[$key] = match (true) {
                Str::contains((string) $key, self::SECRET_WORDS, ignoreCase: true) => self::HIDDEN,
                $value instanceof HasLabel => $value->getLabel(),
                $value instanceof BackedEnum => $value->value,
                is_array($value) => self::clean($value),
                default => $value,
            };
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>|null  $values
     */
    public static function text(?array $values): string
    {
        $lines = [];

        foreach ($values ?? [] as $key => $value) {
            $lines[] = self::label($key).': '.self::value($key, $value);
        }

        return implode('; ', $lines);
    }

    private static function label(string $key): string
    {
        return $key === 'is_active' ? 'Active' : Str::ucfirst(str_replace('_', ' ', Str::chopEnd($key, '_paise')));
    }

    private static function value(string $key, mixed $value): string
    {
        return match (true) {
            $value === null => '-',
            is_bool($value) => YesNo::text($value),
            is_int($value) && str_ends_with($key, '_paise') => Money::format($value),
            is_array($value) && array_is_list($value) && ! array_filter($value, is_array(...)) => implode(', ', $value),
            is_array($value) => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };
    }
}
