<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $fillable = [
        'business_name',
        'contact_person',
        'mobile',
        'email',
        'website',
        'business_type',
        'address',
        'area_locality',
        'city_village',
        'landmark',
        'district',
        'state',
        'pincode',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
