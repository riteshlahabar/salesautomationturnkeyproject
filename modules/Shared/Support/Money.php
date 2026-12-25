<?php

namespace Modules\Shared\Support;

use InvalidArgumentException;

/**
 * Money is integer paise in code and storage, rupees with Indian grouping on screen. No floats.
 */
final class Money
{
    private const string PATTERN = '/^(\d{1,10}|\d{1,3}(?:,\d{2,3})*,\d{3})(?:\.(\d{1,2}))?$/';

    /** ₹1,000 crore. */
    public const int MAX_PAISE = 1_000_000_000_000;

    public static function isValid(string $rupees): bool
    {
        return preg_match(self::PATTERN, self::strip($rupees)) === 1;
    }

    public static function toPaise(string $rupees): int
    {
        if (preg_match(self::PATTERN, self::strip($rupees), $parts) !== 1) {
            throw new InvalidArgumentException('Not a rupee amount.');
        }

        return (int) str_replace(',', '', $parts[1]) * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** 15000000 => "₹1,50,000" */
    public static function format(int $paise): string
    {
        return ($paise < 0 ? '-' : '').'₹'.self::grouped(abs($paise));
    }

    /** 15000000 => "1,50,000" */
    public static function grouped(int $paise): string
    {
        return self::group((string) intdiv($paise, 100)).self::decimals($paise);
    }

    /** 15000000 => "150000" */
    public static function plain(int $paise): string
    {
        return intdiv($paise, 100).self::decimals($paise);
    }

    private static function decimals(int $paise): string
    {
        $rest = abs($paise) % 100;

        return $rest === 0 ? '' : '.'.str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
    }

    private static function group(string $rupees): string
    {
        $lastThree = substr($rupees, -3);
        $rest = substr($rupees, 0, -3);

        return $rest === '' ? $lastThree : preg_replace('/\B(?=(\d{2})+$)/', ',', $rest).','.$lastThree;
    }

    private static function strip(string $rupees): string
    {
        return trim(str_replace(['₹', ' '], '', $rupees));
    }
}
