<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Support\BusinessCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BusinessCodeTest extends TestCase
{
    public function test_ids_stay_unique_when_they_get_longer(): void
    {
        $this->assertSame(
            ['TB-000123', 'TB-999999', 'TB-1000000', 'TB-1000001'],
            array_map(BusinessCode::from(...), [123, 999999, 1000000, 1000001]),
        );
    }

    #[DataProvider('searches')]
    public function test_a_search_is_read_as_an_id_only_with_its_prefix(string $text, ?int $id): void
    {
        $this->assertSame($id, BusinessCode::idIn($text));
    }

    /** @return array<string, array{string, int|null}> */
    public static function searches(): array
    {
        return [
            'as shown' => ['TB-000123', 123],
            'typed loosely' => [' tb 123 ', 123],
            'long' => ['TB-1000001', 1000001],
            'a mobile number' => ['9000000001', null],
            'a name' => ['TB-Traders', null],
            'too long for the database' => ['TB-9999999999999999999', null],
        ];
    }
}
