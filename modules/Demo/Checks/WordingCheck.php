<?php

namespace Modules\Demo\Checks;

use DOMNode;
use Modules\Demo\Data\Finding;

/** Nothing confidential, no money, no contact details, no links and no leftovers in the words on the page. */
class WordingCheck implements DemoCheck
{
    private const CRITICAL = [
        'money' => '/₹|€|£|\$\s?\d|\b(rs|inr|usd)\b\.?\s?\d|\d\s?(inr|usd)\b|\brupees?\b|\d\s?(lakhs?|lacs?|crores?)\b|\d\s?\/-/iu',
        'a link or web address' => '#https?:|\bwww\.|\b[a-z0-9-]+\.(com|in|net|org|io|co|app|live|dev|shop)\b#iu',
        'an email address' => '/[^\s@]+@[^\s@]+\.[a-z]{2,}/iu',
        'a phone number' => '/(?<!\d)(\+?91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}(?!\d)/',
        'an unfinished text' => '/lorem ipsum|dolor sit|\bTODO\b|\bFIXME\b|\bTBD\b|\{\{|\}\}|\[object|\[(insert|your|name)\b|\bundefined\b|\bNaN\b|<\/?[a-z]+>|\bas an AI\b|language model/iu',
    ];

    public function run(DemoFile $file): array
    {
        $findings = [];
        $names = array_unique(array_map(fn (DOMNode $name): string => trim($name->textContent), $file->find('//*[@data-business]')));
        $words = $this->forbiddenWords();
        $texts = $file->find('//body//text()[normalize-space()][not(ancestor::script)][not(ancestor::*[@data-business])] | //body//@aria-label | //body//@value');

        foreach ($texts as $text) {
            // The business may really be called "Low Cost Furniture".
            $value = str_ireplace($names, '', (string) $text->nodeValue);

            foreach ([...self::CRITICAL, 'a word that is not for clients' => $words] as $problem => $pattern) {
                if (preg_match($pattern, $value, $match) === 1) {
                    $findings[] = Finding::critical('wording', "The text has {$problem}: \"{$match[0]}\".", $file->partOf($text));
                }
            }

            if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $value, $match) === 1) {
                $findings[] = Finding::warning('wording', "The date \"{$match[0]}\" is not written as dd/mm/yyyy.", $file->partOf($text));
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
