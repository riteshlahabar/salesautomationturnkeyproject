<?php

namespace Modules\Leads\Headings;

use Modules\Leads\Support\BusinessFields;

/**
 * Other ways people write the 13 headings. Compared without capitals, spaces and signs.
 */
final class HeadingAliases
{
    private const array ALIASES = [
        'business_name' => ['business', 'nameofbusiness', 'company', 'companyname', 'nameofcompany', 'firm', 'firmname', 'shopname', 'organisation', 'organization', 'organisationname', 'organizationname'],
        'contact_person' => ['contactpersonname', 'contactname', 'nameofcontactperson', 'person', 'personname', 'owner', 'ownername', 'proprietor', 'proprietorname'],
        'mobile' => ['mobileno', 'mobilenumber', 'mobilenos', 'mob', 'mobno', 'phone', 'phoneno', 'phonenumber', 'contactno', 'contactnumber', 'cell', 'cellno', 'whatsapp', 'whatsappno', 'whatsappnumber'],
        'email' => ['emailid', 'emailaddress', 'mail', 'mailid'],
        'website' => ['websiteurl', 'websiteaddress', 'websitelink', 'web', 'weburl', 'webaddress', 'site', 'url'],
        'business_type' => ['typeofbusiness', 'businesscategory', 'category', 'type', 'industry'],
        'address' => ['fulladdress', 'businessaddress', 'addressline', 'addressline1', 'address1', 'streetaddress'],
        'area_locality' => ['area', 'locality', 'arealocalityname'],
        'city_village' => ['city', 'village', 'town', 'cityname', 'villagename', 'citytown', 'cityvillagetown', 'cityortown', 'cityorvillage', 'villagecity', 'townvillage', 'citytownvillage'],
        'landmark' => ['nearestlandmark', 'nearlandmark', 'nearby'],
        'district' => ['dist', 'districtname', 'distt'],
        'state' => ['statename'],
        'pincode' => ['pin', 'pinno', 'pincodeno', 'pincodenumber', 'postalcode', 'postcode', 'zip', 'zipcode'],
    ];

    public static function field(string $heading): ?string
    {
        $plain = self::plain($heading);

        foreach (BusinessFields::LABELS as $field => $label) {
            if ($plain === self::plain($label) || in_array($plain, self::ALIASES[$field], true)) {
                return $field;
            }
        }

        return null;
    }

    private static function plain(string $heading): string
    {
        $heading = (string) preg_replace('/\([^)]*\)/', '', mb_strtolower($heading));

        return (string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $heading);
    }
}
