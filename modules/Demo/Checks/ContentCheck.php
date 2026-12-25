<?php

namespace Modules\Demo\Checks;

use DOMNode;
use Modules\Demo\Data\Finding;

/** The quality of the words, as far as code can see it: nothing unfinished, cut off or written twice, and real dates. */
class ContentCheck implements DemoCheck
{
    private const NAME = 'content';

    /** Where ContentTidy cuts a text; a shorter one with dots at the end was written like that. */
    private const SHORTEST_CUT = 30;

    private const UNFINISHED = '/lorem ipsum|dolor sit|(?-i:\b(TODO|FIXME|TBD|NaN|undefined|XX+)\b)|^(null|undefined)$|\{\{|\}\}|\[object|\[\p{L}[\p{L} _-]{1,40}\]|<\/?[a-z][a-z _]*>|\b(your|sample|dummy) text\b|\bplaceholder\b|\bname here\b|\bdd\/mm\/yyyy\b|\bas an AI\b|language model/iu';

    /** "Product 1" or "Customer A", as the whole text. */
    private const GENERIC = '/^(product|item|customer|user|service|category|supplier) (\d{1,2}|[a-c])$/iu';

    private const TWICE = '/(?<![\p{L}\p{N}\'’-])(\p{L}{2,})\s+\1(?![\p{L}\p{N}\'’-])/iu';

    /** Only small letters: "Class A" is complete. */
    private const HANGING = '/(\s(and|or|the|a|an|of|with)|[,(–-])$/u';

    private const MONTH = '(Jan(uary)?|Feb(ruary)?|Mar(ch)?|Apr(il)?|May|June?|July?|Aug(ust)?|Sept?(ember)?|Oct(ober)?|Nov(ember)?|Dec(ember)?)\b';

    public function run(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->texts() as [$text, $node]) {
            $part = $file->partOf($node);
            $isLast = ! $file->has('following-sibling::node()[normalize-space()]', $node);

            foreach ([...$this->words($text), ...($isLast ? $this->end($text) : []), ...$this->dates($text)] as [$isCritical, $message]) {
                $findings[] = $isCritical ? Finding::critical(self::NAME, $message, $part) : Finding::warning(self::NAME, $message, $part);
            }
        }

        return [...$this->empty($file), ...array_values(array_unique($findings, SORT_REGULAR))];
    }

    /** @return list<Finding> Places for a text that hold none. The script fills some of them later. */
    private function empty(DemoFile $file): array
    {
        $filledLater = '@data-error or @data-count or @data-notice';

        return array_map(
            fn (DOMNode $place): Finding => Finding::critical(self::NAME, 'A text is empty.', $file->partOf($place)),
            $file->find("//p[not({$filledLater})][not(@class='intro')][not(normalize-space())] | //span[not(@class) or @class='pill' or @class='amount'][not(normalize-space())]"),
        );
    }

    /** @return list<array{bool, string}> Critical or not, and the message */
    private function words(string $text): array
    {
        $found = [];

        if (preg_match(self::UNFINISHED, $text, $match) === 1) {
            $found[] = [true, "The text has an unfinished text: \"{$match[0]}\"."];
        }

        if (preg_match(self::GENERIC, $text) === 1) {
            $found[] = [false, "\"{$text}\" is a stand-in, not a real example."];
        }

        if (preg_match(self::TWICE, $text, $match) === 1) {
            $found[] = [false, "A word is written twice: \"{$match[0]}\"."];
        }

        return $found;
    }

    /** @return list<array{bool, string}> */
    private function end(string $text): array
    {
        $end = mb_substr($text, -40);

        if (preg_match('/(\.\.\.|…)$/u', $text) === 1) {
            return [[mb_strlen($text) > self::SHORTEST_CUT, "The text is cut off: \"{$end}\"."]];
        }

        return preg_match(self::HANGING, $text) === 1 ? [[false, "The text seems to stop too early: \"{$end}\"."]] : [];
    }

    /** @return list<array{bool, string}> */
    private function dates(string $text): array
    {
        $found = [];
        $otherWays = [
            '/\b\d{4}([-\/.])\d{1,2}\1\d{1,2}\b/',
            '/\b\d{1,2}([-.])\d{1,2}\1\d{4}\b/',
            '/\b\d{1,2}(st|nd|rd|th)?\s'.self::MONTH.'(,?\s\d{4}\b)?/',
            '/\b'.self::MONTH.'\s\d{1,2}(st|nd|rd|th)?,?\s\d{4}\b/',
        ];

        foreach ($otherWays as $pattern) {
            if (preg_match($pattern, $text, $match) === 1) {
                $found[] = [false, "The date \"{$match[0]}\" is not written as dd/mm/yyyy."];
            }
        }

        preg_match_all('~(?<![\d/])(\d{1,2})/(\d{1,2})/(\d{4}|\d{2})(?![\d/])~', $text, $dates, PREG_SET_ORDER);

        foreach ($dates as [$date, $day, $month, $year]) {
            if (! checkdate((int) $month, (int) $day, (int) $year)) {
                $found[] = [true, "The date \"{$date}\" does not exist as dd/mm/yyyy."];
            } elseif (strlen($date) !== 10) {
                $found[] = [false, "The date \"{$date}\" is not written as dd/mm/yyyy."];
            }
        }

        return $found;
    }
}
