<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Support\BusinessFields;
use Modules\Leads\Support\BusinessInput;
use PHPUnit\Framework\TestCase;

class BusinessInputTest extends TestCase
{
    public function test_values_get_one_format(): void
    {
        $clean = BusinessInput::clean([
            'business_name' => "  Ganesh \n Traders\0 ",
            'mobile' => 9876543210.0,
            'email' => 'Info@Example.COM',
            'website' => 'WWW.Example.com',
            'city_village' => 'Pune',
            'pincode' => '411 001',
            'state' => '   ',
            'unknown' => 'x',
        ]);

        $this->assertSame(BusinessFields::keys(), array_keys($clean));
        $this->assertSame('Ganesh Traders', $clean['business_name']);
        $this->assertSame('9876543210', $clean['mobile']);
        $this->assertSame('info@example.com', $clean['email']);
        $this->assertSame('https://www.example.com', $clean['website']);
        $this->assertSame('411001', $clean['pincode']);
        $this->assertNull($clean['state']);
        $this->assertNull($clean['address']);
    }

    public function test_a_value_that_is_not_understood_stays_as_typed(): void
    {
        $clean = BusinessInput::clean(['mobile' => '12345', 'website' => 'not a site', 'pincode' => 411001.0]);

        $this->assertSame('12345', $clean['mobile']);
        $this->assertSame('not a site', $clean['website']);
        $this->assertSame('411001', $clean['pincode']);
    }

    public function test_odd_values_do_not_break_it(): void
    {
        $this->assertNull(BusinessInput::text(['a']));
        $this->assertNull(BusinessInput::text(null));
        $this->assertSame('?', BusinessInput::text("\xFF"));
        $this->assertSame('411001', BusinessInput::text(411001));
    }
}
