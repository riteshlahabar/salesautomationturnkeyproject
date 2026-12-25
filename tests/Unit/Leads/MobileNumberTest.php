<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Support\MobileNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MobileNumberTest extends TestCase
{
    #[DataProvider('goodNumbers')]
    public function test_every_way_of_writing_a_number_gives_the_same_ten_digits(string $typed): void
    {
        $this->assertSame('9876543210', MobileNumber::normalise($typed));
    }

    public static function goodNumbers(): array
    {
        return array_map(fn (string $typed): array => [$typed], [
            '9876543210', ' 98765 43210 ', '98765-43210', '09876543210', '919876543210', '+91 98765 43210',
            '+91-(0)98765.43210', '00919876543210', '9876543210.0', "\u{202A}+919876543210\u{202C}",
        ]);
    }

    #[DataProvider('wrongNumbers')]
    public function test_a_number_that_is_not_an_indian_mobile_is_refused(string $typed): void
    {
        $this->assertNull(MobileNumber::normalise($typed));
    }

    public static function wrongNumbers(): array
    {
        return array_map(fn (string $typed): array => [$typed], [
            '', '12345', '5876543210', '98765432101', '+1 9876543210', '9.87654E+9', '9876543210/9876543211',
            '9876543210 9876543211', 'call 9876543210', '020 25678901',
        ]);
    }
}
