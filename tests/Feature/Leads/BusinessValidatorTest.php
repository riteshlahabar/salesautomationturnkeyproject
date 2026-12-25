<?php

namespace Tests\Feature\Leads;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Leads\Support\BusinessFields;
use Modules\Leads\Support\BusinessInput;
use Modules\Leads\Validation\BusinessRules;
use Modules\Leads\Validation\BusinessValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BusinessValidatorTest extends TestCase
{
    private const array GOOD = [
        'business_name' => 'Ganesh Traders', 'mobile' => '+91 98765 43210', 'city_village' => 'Pune',
        'email' => 'info@ganesh.in', 'website' => 'ganesh.in', 'pincode' => '411 001',
    ];

    public function test_good_values_are_returned_clean(): void
    {
        $clean = app(BusinessValidator::class)->validate(self::GOOD);

        $this->assertSame(BusinessFields::keys(), array_keys($clean));
        $this->assertSame('9876543210', $clean['mobile']);
        $this->assertSame('https://ganesh.in', $clean['website']);
        $this->assertSame('411001', $clean['pincode']);
    }

    #[DataProvider('mistakes')]
    public function test_each_field_has_its_own_message(string $field, mixed $value, string $message): void
    {
        $clean = BusinessInput::clean([...self::GOOD, $field => $value]);

        $this->assertSame([$field => $message], app(BusinessValidator::class)->problems($clean));
    }

    public static function mistakes(): array
    {
        $mobile = 'Enter one 10-digit Indian mobile number, starting with 6, 7, 8 or 9.';
        $website = 'Enter a website address such as www.example.com.';

        return [
            ['business_name', ' ', 'Enter the business name.'],
            ['business_name', str_repeat('अ', 256), 'Business name can have at most 255 characters.'],
            ['mobile', null, 'Enter the mobile number.'],
            ['mobile', '12345', $mobile],
            ['city_village', '', 'Enter the city or village.'],
            ['email', 'info@', 'Enter one email address such as name@example.com.'],
            ['email', 'a@b.com, c@d.com', 'Enter one email address such as name@example.com.'],
            ['website', 'not a site', $website],
            ['website', 'javascript:alert(1)', $website],
            ['website', 'ganesh.in/'.str_repeat('a', 250), 'Website can have at most 255 characters.'],
            ['pincode', '41100', 'Enter a 6-digit pincode.'],
            ['pincode', '011001', 'Enter a 6-digit pincode.'],
            ['landmark', str_repeat('a', 256), 'Landmark can have at most 255 characters.'],
        ];
    }

    public function test_all_wrong_fields_are_reported_together(): void
    {
        try {
            app(BusinessValidator::class)->validate(['mobile' => '1']);
            $this->fail('The values were accepted.');
        } catch (ValidationException $error) {
            $this->assertSame(['business_name', 'mobile', 'city_village'], array_keys($error->errors()));
        }
    }

    public function test_a_form_can_use_the_rules_on_values_as_typed(): void
    {
        $this->assertTrue(Validator::make(self::GOOD, BusinessRules::rules(), BusinessRules::messages())->passes());
    }
}
