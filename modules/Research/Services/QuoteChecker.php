<?php

namespace Modules\Research\Services;

use Illuminate\Support\Collection;
use Modules\Research\Models\ResearchSource;

/** Decides whether a fact from the AI is really on a page that we read. */
class QuoteChecker
{
    private const SHORTEST_QUOTE = 8;

    /**
     * @param  Collection<int, ResearchSource>  $sources
     * @return ResearchSource|string The page that has the quote, or why the fact is not proven
     */
    public function check(string $statement, string $quote, Collection $sources): ResearchSource|string
    {
        $quote = $this->plain($quote);

        if (mb_strlen($quote) < self::SHORTEST_QUOTE) {
            return 'The quote is too short to prove it.';
        }

        $source = $sources->first(fn (ResearchSource $source): bool => str_contains($this->plain($source->content), $quote));

        if ($source === null) {
            return 'The quote is not on any page that was read.';
        }

        return $this->hasUnknownNumber($statement, $quote) ? 'The quote does not contain the number in the statement.' : $source;
    }

    private function hasUnknownNumber(string $statement, string $quote): bool
    {
        preg_match_all('/\d+/', $this->numbers($statement), $stated);
        preg_match_all('/\d+/', $this->numbers($quote), $quoted);

        return array_diff($stated[0], $quoted[0]) !== [];
    }

    /** "1,00,000" and "100000" are the same number. */
    private function numbers(string $text): string
    {
        return preg_replace('/(?<=\d),(?=\d)/', '', $text);
    }

    private function plain(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-']);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
