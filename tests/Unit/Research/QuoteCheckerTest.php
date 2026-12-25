<?php

namespace Tests\Unit\Research;

use Modules\Research\Models\ResearchSource;
use Modules\Research\Services\QuoteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuoteCheckerTest extends TestCase
{
    #[DataProvider('facts')]
    public function test_a_fact_needs_its_quote_on_a_page_that_was_read(string $statement, string $quote, bool $isProven): void
    {
        $sources = collect([
            new ResearchSource(['content' => "Welcome\nAsha Dairy"]),
            new ResearchSource(['content' => "We supply milk to 1,200 homes\nin Pune’s old city since 1998."]),
        ]);

        $this->assertSame($isProven, (new QuoteChecker)->check($statement, $quote, $sources) === $sources[1]);
    }

    /** @return array<string, array{string, string, bool}> */
    public static function facts(): array
    {
        return [
            'word for word' => ['It supplies milk to 1200 homes.', 'We supply milk to 1,200 homes', true],
            'other spaces, quotes and capitals' => ['It works in Pune.', "homes in PUNE's old city", true],
            'not on the page' => ['It has 50 branches.', 'We have 50 branches in India', false],
            'number that is not in the quote' => ['It supplies 9000 homes.', 'We supply milk to 1,200 homes', false],
            'too short to prove anything' => ['It is the largest dairy.', 'Pune', false],
            'empty quote' => ['It is the largest dairy.', '  ', false],
        ];
    }
}
