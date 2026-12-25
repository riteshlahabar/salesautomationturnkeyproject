<?php

namespace Modules\Leads\Models;

use Modules\Leads\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Leads\Observers\BusinessObserver;

#[ObservedBy(BusinessObserver::class)]
#[UseFactory(BusinessFactory::class)]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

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

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
