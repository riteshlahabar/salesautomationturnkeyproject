<?php

namespace Modules\Leads\Support;

/**
 * The 13 columns of a business, in the order used by the Excel file.
 */
final class BusinessFields
{
    public const array LABELS = [
        'business_name' => 'Business name',
        'contact_person' => 'Contact person',
        'mobile' => 'Mobile',
        'email' => 'Email',
        'website' => 'Website',
        'business_type' => 'Business type',
        'address' => 'Address',
        'area_locality' => 'Area/Locality',
        'city_village' => 'City/Village',
        'landmark' => 'Landmark',
        'district' => 'District',
        'state' => 'State',
        'pincode' => 'Pincode',
    ];

    public const array REQUIRED = ['business_name', 'mobile', 'city_village'];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    /**
     * The headings of the Excel file, with * on the ones that must be filled.
     *
     * @return list<string>
     */
    public static function headings(): array
    {
        return array_map(
            fn (string $field): string => self::LABELS[$field].(in_array($field, self::REQUIRED, true) ? '*' : ''),
            self::keys(),
        );
    }
}
