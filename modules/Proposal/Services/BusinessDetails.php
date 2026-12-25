<?php

namespace Modules\Proposal\Services;

use Modules\Leads\Models\Business;

/** The details of a business by the names of the portal. */
class BusinessDetails
{
    /** Portal name => our column, its label, and the most characters the portal takes. */
    public const array FIELDS = [
        'business_name' => ['business_name', 'Business name', 180],
        'contact_name' => ['contact_person', 'Contact person', 120],
        'website' => ['website', 'Website', 200],
        'email' => ['email', 'Email', 180],
        'phone' => ['mobile', 'Mobile', 30],
        'industry' => ['business_type', 'Business type', 120],
        'address' => ['address', 'Address', 255],
        'area' => ['area_locality', 'Area/Locality', 150],
        'city' => ['city_village', 'City/Village', 100],
        'landmark' => ['landmark', 'Landmark', 150],
        'district' => ['district', 'District', 100],
        'state' => ['state', 'State', 100],
        'pincode' => ['pincode', 'Pincode', 6],
    ];

    /** @return array<string, string|null> */
    public function of(Business $business): array
    {
        return array_map(fn (array $field): ?string => $business->getAttribute($field[0]), self::FIELDS);
    }
}
