<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Str;
use Modules\Research\Web\InjectionFilter;

/**
 * Takes sentences out of AI text that a client must never read: amounts of money, hours of work,
 * our own cost or margin, ids, links and instructions to an AI.
 */
class ClientText
{
    private const array FORBIDDEN = [
        '/₹|\b(?:rs|inr)\b|\brupees?\b|\d\s*(?:lakhs?|crores?)\b/iu',
        '/\b(?:man|person|developer|designer|tester|development|project manager)[- ]?(?:hours?|days?)\b|\bhours? of (?:effort|development)\b/iu',
        '/\b(?:minimum|lowest|floor) price\b|\bprice floor\b|\bnegotiation (?:range|limit)\b|\b(?:our|turnkey(?:[\'’]s)?|internal|delivery) (?:costs?|margins?|efforts?)\b|\bgross margin\b/iu',
        '/\b(?:prototype-only|research-stage|requires customisation|new_work|third_party)\b/iu',
        '/\b(?:service|component|price|need|opportunity|claim)s?\s+[SKPONC]\d+\b/iu',
        '#https?://|\bwww\.#iu',
        '/\bwe guarantee\b|\bguaranteed? (?:results?|returns?|roi|growth|increase|profits?|sales|revenue)\b/iu',
    ];

    /** Ids in brackets, such as "(C12, U)". */
    private const string BRACKETED_IDS = '/\s*[(\[]\s*(?:[SKPONC]\d+|U)(?:\s*,\s*(?:[SKPONC]\d+|U))*\s*[)\]]/u';

    public function __construct(private readonly InjectionFilter $filter) {}

    /** Can be empty when nothing is fit to be shown. */
    public function clean(string $text, int $limit = 1000): string
    {
        $text = trim((string) preg_replace(['/<[^>]*>/u', self::BRACKETED_IDS, '/\s+/u'], [' ', '', ' '], $this->filter->clean($text)));
        $sentences = preg_split('/(?<=[.!?])(?<!\bRs\.)\s+/iu', $text) ?: [];
        $allowed = array_filter($sentences, fn (string $sentence): bool => ! $this->isForbidden($sentence));

        return Str::limit(implode(' ', $allowed), $limit);
    }

    /**
     * @param  list<string>  $texts
     * @return list<string> Without empty ones
     */
    public function cleanAll(array $texts, int $most, int $limit = 200): array
    {
        $clean = array_map(fn (string $text): string => $this->clean($text, $limit), $texts);

        return array_slice(array_values(array_unique(array_filter($clean, filled(...)))), 0, $most);
    }

    private function isForbidden(string $sentence): bool
    {
        foreach (self::FORBIDDEN as $pattern) {
            if (preg_match($pattern, $sentence) === 1) {
                return true;
            }
        }

        return false;
    }
}
