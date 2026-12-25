<?php

namespace Tests\Unit\Shared;

use Modules\Shared\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_rupees_are_grouped_the_indian_way(int $paise, string $text): void
    {
        $this->assertSame($text, Money::format($paise));
    }

    /**
     * @return list<array{int, string}>
     */
    public static function amounts(): array
    {
        return [
            [0, '₹0'],
            [99_900, '₹999'],
            [100_000, '₹1,000'],
            [2_500_000, '₹25,000'],
            [15_000_000, '₹1,50,000'],
            [1_234_567_850, '₹1,23,45,678.50'],
            [-15_000_000, '-₹1,50,000'],
        ];
    }

    #[DataProvider('typedAmounts')]
    public function test_typed_rupees_become_whole_paise(string $typed, int $paise): void
    {
        $this->assertTrue(Money::isValid($typed));
        $this->assertSame($paise, Money::toPaise($typed));
    }

    /**
     * @return list<array{string, int}>
     */
    public static function typedAmounts(): array
    {
        return [
            ['50000', 5_000_000],
            ['1,50,000', 15_000_000],
            ['₹ 1,50,000.5', 15_000_050],
            ['0.29', 29],
            ['1000.07', 100_007],
        ];
    }

    #[DataProvider('wrongAmounts')]
    public function test_other_text_is_refused(string $typed): void
    {
        $this->assertFalse(Money::isValid($typed));
    }

    /**
     * @return list<array{string}>
     */
    public static function wrongAmounts(): array
    {
        return [[''], ['abc'], ['-5'], ['1.234'], ['1e5'], ['1,2'], ['50000 only']];
    }
}
