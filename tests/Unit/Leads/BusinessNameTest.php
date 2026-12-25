<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Matching\BusinessName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BusinessNameTest extends TestCase
{
    private const int NEEDED = 80;

    #[DataProvider('names')]
    public function test_it_tells_alike_names_from_different_ones(string $first, string $second, bool $isAlike): void
    {
        $score = BusinessName::score(BusinessName::key($first, 'Pune'), BusinessName::key($second, 'Pune'));

        $this->assertSame($isAlike, $score >= self::NEEDED, "Score {$score}");
    }

    public static function names(): array
    {
        return [
            'company ending' => ['Ganesh Traders Pvt. Ltd.', 'GANESH TRADERS', true],
            'city in the name' => ['Ganesh Traders Pune', 'Ganesh Traders', true],
            'M/s in front' => ['M/s Ganesh Traders', 'Ganesh Traders', true],
            'spelling of Shree' => ['Shree Ganesh Traders', 'Sri Ganesh Traders', true],
            'space' => ['Ganesh Traders', 'GaneshTraders', true],
            'typing mistake' => ['Ganesh Traders', 'Ganesh Tradres', true],
            'longer name' => ['Ganesh Traders', 'Ganesh Traders and Wholesale', true],
            'Marathi' => ['गणेश ट्रेडर्स', 'गणेश ट्रेडर्स प्रा', true],
            'other trade' => ['Ganesh Traders', 'Ganesh Hospital', false],
            'one common word' => ['Ganesh', 'Ganesh Hospital', false],
            'other name' => ['Ganesh Traders', 'Om Sai Motors', false],
            'other Marathi name' => ['गणेश ट्रेडर्स', 'साई मोटर्स', false],
        ];
    }

    public function test_a_name_of_only_common_words_is_kept(): void
    {
        $this->assertSame('the company', BusinessName::key('The Company'));
        $this->assertSame('pune', BusinessName::key('Pune', 'Pune'));
    }

    public function test_names_without_letters_are_never_alike(): void
    {
        $this->assertSame('', BusinessName::key('***'));
        $this->assertSame(0, BusinessName::score('', ''));
    }
}
