<?php

namespace Modules\Leads\Validation;

use Modules\Leads\Support\BusinessFields;

/**
 * The one set of rules for a business, for the Excel upload and the form.
 */
final class BusinessRules
{
    public const int MAX_LENGTH = 255;

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $rules = [];

        foreach (BusinessFields::keys() as $field) {
            $presence = in_array($field, BusinessFields::REQUIRED, true) ? 'required' : 'nullable';
            $rules[$field] = ['bail', $presence, 'string', 'max:'.self::MAX_LENGTH];
        }

        $rules['mobile'][] = new IndianMobile;
        $rules['email'][] = 'email:filter';
        $rules['website'][] = new WebsiteLink;
        $rules['pincode'][] = 'regex:/^[1-9]\d{2}\s?\d{3}$/D';

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $messages = [
            'business_name.required' => 'Enter the business name.',
            'mobile.required' => 'Enter the mobile number.',
            'city_village.required' => 'Enter the city or village.',
            'email.email' => 'Enter one email address such as name@example.com.',
            'pincode.regex' => 'Enter a 6-digit pincode.',
        ];

        foreach (BusinessFields::LABELS as $field => $label) {
            $messages["{$field}.string"] = "{$label} must be text.";
            $messages["{$field}.max"] = "{$label} can have at most ".self::MAX_LENGTH.' characters.';
        }

        return $messages;
    }
}
