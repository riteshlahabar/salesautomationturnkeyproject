<?php

namespace Tests\Unit\Shared;

use Modules\Shared\Sheets\FormulaGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormulaGuardTest extends TestCase
{
    #[DataProvider('riskyTexts')]
    public function test_risky_text_is_quoted_and_comes_back_unchanged(string $text): void
    {
        $protected = FormulaGuard::protect($text);

        $this->assertSame("'".$text, $protected);
        $this->assertSame($text, FormulaGuard::restore($protected));
    }

    /**
     * @return list<array{string}>
     */
    public static function riskyTexts(): array
    {
        return [['=1+1'], ['+91'], ['-5'], ['@SUM(A1)'], ["\t=1"], ["\r=1"], ["'=1"]];
    }

    public function test_normal_text_is_left_alone(): void
    {
        foreach (['CRM / ERP', "Ravi's shop", "'quoted'", ''] as $text) {
            $this->assertSame($text, FormulaGuard::protect($text));
            $this->assertSame($text, FormulaGuard::restore($text));
        }
    }
}
