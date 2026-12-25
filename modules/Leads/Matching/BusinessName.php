<?php

namespace Modules\Leads\Matching;

use Normalizer;

/**
 * Compares business names without company endings, the city and spelling of "Shree".
 */
final class BusinessName
{
    private const array IGNORED = [
        'pvt', 'private', 'ltd', 'limited', 'llp', 'co', 'company', 'inc', 'corp', 'corporation', 'and', 'the',
    ];

    private const array SAME_WORD = ['shree' => 'shri', 'shre' => 'shri', 'sri' => 'shri', 'sree' => 'shri'];

    public static function key(string $name, string $city = ''): string
    {
        $name = (string) preg_replace('/^\s*m\s*\/\s*s\b/iu', ' ', $name);
        $words = self::words($name);
        $useful = array_diff($words, self::IGNORED, self::words($city));
        $words = $useful === [] ? $words : $useful;

        $words = array_map(fn (string $word): string => self::SAME_WORD[$word] ?? $word, $words);

        return mb_substr(implode(' ', $words), 0, 255);
    }

    /** Names are only compared when they start with the same three letters. */
    public static function block(string $key): string
    {
        return mb_substr(str_replace(' ', '', $key), 0, 3);
    }

    /**
     * How alike two keys are, 0 to 100.
     */
    public static function score(string $first, string $second): int
    {
        if (self::startsWithAllWords($first, $second) || self::startsWithAllWords($second, $first)) {
            return 95;
        }

        $first = str_replace(' ', '', $first);
        $second = str_replace(' ', '', $second);

        if ($first === $second) {
            return $first === '' ? 0 : 100;
        }

        [$first, $second] = self::singleBytes($first, $second);
        $longest = max(strlen($first), strlen($second));

        return (int) floor(100 * (1 - levenshtein($first, $second) / $longest));
    }

    /** "Ganesh Traders" and "Ganesh Traders Wholesale"; one word alone is too little to go by. */
    private static function startsWithAllWords(string $long, string $short): bool
    {
        return str_contains($short, ' ') && str_starts_with($long, $short.' ');
    }

    /**
     * levenshtein() counts bytes, so every different letter is given its own byte.
     *
     * @return array{string, string}
     */
    private static function singleBytes(string $first, string $second): array
    {
        if (mb_check_encoding($first.$second, 'ASCII')) {
            return [$first, $second];
        }

        $letters = array_values(array_unique(mb_str_split($first.$second)));
        $bytes = [];

        foreach ($letters as $position => $letter) {
            $bytes[$letter] = chr($position % 256);
        }

        return [strtr($first, $bytes), strtr($second, $bytes)];
    }

    /**
     * @return list<string>
     */
    private static function words(string $text): array
    {
        $text = Normalizer::normalize(mb_strtolower($text), Normalizer::FORM_C) ?: '';

        return preg_split('/[^\p{L}\p{M}\p{N}]+/u', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
