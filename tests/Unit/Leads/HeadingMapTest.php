<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Headings\HeadingAliases;
use Modules\Leads\Headings\HeadingMap;
use Modules\Leads\Support\BusinessFields;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HeadingMapTest extends TestCase
{
    public function test_all_thirteen_headings_are_known_with_or_without_a_star(): void
    {
        foreach (BusinessFields::LABELS as $field => $label) {
            $this->assertSame($field, HeadingAliases::field($label));
            $this->assertSame($field, HeadingAliases::field(mb_strtoupper(" {$label} * ")));
        }
    }

    #[DataProvider('variations')]
    public function test_normal_variations_are_known(string $heading, ?string $field): void
    {
        $this->assertSame($field, HeadingAliases::field($heading));
    }

    public static function variations(): array
    {
        return [
            ['Company Name', 'business_name'], ['Name of Business', 'business_name'], ['Owner Name', 'contact_person'],
            ['Mobile No.', 'mobile'], ['Phone Number', 'mobile'], ['WhatsApp No', 'mobile'], ['Mobile (10 digits)', 'mobile'],
            ['E-mail ID', 'email'], ['Web Site', 'website'], ['Category', 'business_type'], ['Area / Locality', 'area_locality'],
            ['City', 'city_village'], ['city_village', 'city_village'], ['Village/City', 'city_village'], ['Dist.', 'district'],
            ['Pin Code', 'pincode'], ['PIN', 'pincode'], ['Remarks', null], ['', null], ['*', null],
        ];
    }

    public function test_columns_can_be_in_any_order_and_unknown_ones_are_left_out(): void
    {
        $map = HeadingMap::from(['Remarks', 'City', 'Phone', null, 'Company']);
        $row = $map->read(['call later', 'Pune', '98765 43210', 'x', 'Ganesh Traders']);

        $this->assertSame('Ganesh Traders', $row['business_name']);
        $this->assertSame('9876543210', $row['mobile']);
        $this->assertSame('Pune', $row['city_village']);
        $this->assertNull($row['email']);
        $this->assertCount(13, $row);
    }

    public function test_a_row_with_nothing_in_known_columns_is_blank(): void
    {
        $map = HeadingMap::from(['Company', 'Phone', 'City', 'Remarks']);

        $this->assertNull($map->read(['', ' ', null, 'total']));
        $this->assertNull($map->read([]));
        $this->assertNotNull($map->read(['Ganesh']));
    }

    public function test_every_missing_required_heading_is_named(): void
    {
        try {
            HeadingMap::from(['Business name', 'Email']);
            $this->fail('The sheet was accepted.');
        } catch (UnusableSheet $error) {
            $this->assertSame([
                'The column "Mobile" is missing.',
                'The column "City/Village" is missing.',
            ], $error->problems);
        }
    }

    public function test_two_columns_for_the_same_field_are_refused(): void
    {
        $this->expectException(UnusableSheet::class);
        $this->expectExceptionMessage('More than one column is for "Mobile". Keep only one.');

        HeadingMap::from(['Business name', 'Mobile', 'Phone', 'City']);
    }
}
