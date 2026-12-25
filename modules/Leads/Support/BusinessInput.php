<?php

namespace Modules\Leads\Support;

use Stringable;

/**
 * Turns form or Excel values into one clean format. A value that cannot be
 * understood stays as typed, so the validation message can point at it.
 */
final class BusinessInput
{
    /**
     * @param  array<string, mixed>  $values
     * @return array<string, string|null> all 13 fields
     */
    public static function clean(array $values): array
    {
        $clean = [];

        foreach (BusinessFields::keys() as $field) {
            $clean[$field] = self::text($values[$field] ?? null);
        }

        if ($clean['mobile'] !== null) {
            $clean['mobile'] = MobileNumber::normalise($clean['mobile']) ?? $clean['mobile'];
        }

        if ($clean['email'] !== null) {
            $clean['email'] = mb_strtolower($clean['email']);
        }

        if ($clean['website'] !== null) {
            $clean['website'] = WebsiteAddress::normalise($clean['website']) ?? $clean['website'];
        }

        if ($clean['pincode'] !== null) {
            $clean['pincode'] = (string) preg_replace(['/\.0+$/', '/\s+/'], '', $clean['pincode']);
        }

        return $clean;
    }

    public static function text(mixed $value): ?string
    {
        $text = match (true) {
            is_float($value) && floor($value) === $value => sprintf('%.0f', $value),
            is_scalar($value), $value instanceof Stringable => (string) $value,
            default => '',
        };

        $text = (string) preg_replace('/[\p{Cc}\s]+/u', ' ', mb_scrub($text, 'UTF-8'));
        $text = trim($text);

        return $text === '' ? null : $text;
    }
}
