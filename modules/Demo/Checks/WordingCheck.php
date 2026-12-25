<?php

namespace Modules\Demo\Checks;

use Modules\Demo\Data\Finding;

/** Nothing confidential, no money, no contact details and no links in the words on the page. */
class WordingCheck implements DemoCheck
{
    private const CRITICAL = [
        'money' => '/₹|€|£|\$\s?\d|\b(rs|inr|usd)\b\.?\s?\d|\d\s?(inr|usd)\b|\brupees?\b|\d\s?(lakhs?|lacs?|crores?)\b|\d\s?\/-|\b(rs|inr|usd)\b\.?\s*($|\))|\bpaise\b|\d\s?%\s?off\b/iu',
        'a link or web address' => '#https?:|\bwww\.|\b[a-z0-9-]+\.(com|in|net|org|io|co|app|live|dev|shop)\b#iu',
        'an email address' => '/[^\s@]+@[^\s@]+\.[a-z]{2,}/iu',
        'a phone number' => '/(?<!\d)(\+?91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}(?!\d)/',
    ];

    public function run(DemoFile $file): array
    {
        $findings = [];
        $words = $this->forbiddenWords();

        foreach ($file->texts() as [$text, $node]) {
            foreach ([...self::CRITICAL, 'a word that is not for clients' => $words] as $problem => $pattern) {
                if (preg_match($pattern, $text, $match) === 1) {
                    $findings[] = Finding::critical('wording', "The text has {$problem}: \"{$match[0]}\".", $file->partOf($node));
                }
            }
        }

        return array_values(array_unique($findings, SORT_REGULAR));
    }

    private function forbiddenWords(): string
    {
        $words = array_map(fn (string $word): string => preg_quote($word, '/'), config('demo.forbidden_words'));

        return '/(?<![\p{L}\p{N}])('.implode('|', $words).')(?![\p{L}\p{N}])/iu';
    }
}
