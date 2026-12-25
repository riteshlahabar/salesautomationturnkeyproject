<?php

namespace Modules\Demo\Checks;

use DOMNode;
use Illuminate\Support\Str;
use Modules\Demo\Content\Text;
use Modules\Demo\Data\Finding;

/** The demo is for this business and spells its name right everywhere. */
class BusinessNameCheck implements DemoCheck
{
    private const NAME = 'branding';

    /** A shorter name, or one of a single word, is too often like another word or a person's name. */
    private const SHORTEST = 8;

    /** Two changed letters: "Diary" for "Dairy" is two. */
    private const MOST_MISTAKES = 2;

    private const COMPANY_FORM = '/\b(private|pvt|limited|ltd|llp|opc|inc)\b\.?/iu';

    public function __construct(private readonly string $businessName) {}

    public function run(DemoFile $file): array
    {
        $findings = [];
        $name = Text::line($this->businessName, 255);

        foreach ($file->find('//*[@data-business]') as $place) {
            if (trim($place->textContent) !== $name) {
                $findings[] = Finding::critical(self::NAME, 'The page is made for another business name.');
            }
        }

        foreach ($file->texts() as [$text, $node]) {
            $findings = [...$findings, ...$this->mistakes($text, $node, $file)];
        }

        return array_values(array_unique($findings, SORT_REGULAR));
    }

    /** @return list<Finding> */
    private function mistakes(string $text, DOMNode $node, DemoFile $file): array
    {
        $wrong = $this->misspelt($text);

        if ($wrong !== null) {
            return [Finding::critical(self::NAME, "The name of the business is written wrong: \"{$wrong}\".", $file->partOf($node))];
        }

        if (preg_match('/\bwelcome to ((?-i:\p{Lu})[\p{L}&\'’.]+(?:\s(?-i:\p{Lu})[\p{L}&\'’.]+)+)/iu', $text, $match) === 1) {
            return [Finding::warning(self::NAME, "The text welcomes people to \"{$match[1]}\", which is not the name of the business.", $file->partOf($node))];
        }

        return [];
    }

    /** Words that look like the name but are not the same, or null. */
    private function misspelt(string $text): ?string
    {
        $nameWords = $this->words((string) preg_replace(self::COMPANY_FORM, '', $this->businessName));
        $name = $this->plain($nameWords);

        if (count($nameWords) < 2 || strlen($name) < self::SHORTEST) {
            return null;
        }

        $words = $this->words($text);

        foreach ([count($nameWords), count($nameWords) - 1, count($nameWords) + 1] as $length) {
            for ($start = 0; $start + $length <= count($words); $start++) {
                $some = array_slice($words, $start, $length);
                $plain = $this->plain($some);
                $isName = array_filter($some, fn (string $word): bool => preg_match('/^[\p{Lu}\p{Lo}\p{N}&]/u', $word) !== 1) === [];

                if ($isName && rtrim($plain, 's') !== rtrim($name, 's') && levenshtein($plain, $name) <= self::MOST_MISTAKES) {
                    return implode(' ', $some);
                }
            }
        }

        return null;
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{M}\p{N}&]+/u', (string) preg_replace('/[\'’]s\b/u', '', $text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** @param  list<string>  $words */
    private function plain(array $words): string
    {
        return strtolower(Str::ascii(implode('', $words)));
    }
}
