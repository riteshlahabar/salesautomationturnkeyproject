<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Leads\Factories\BusinessFactory;
use Modules\Leads\Matching\MatchKeys;
use Modules\Leads\Observers\BusinessObserver;
use Modules\Leads\Policies\BusinessPolicy;

#[ObservedBy(BusinessObserver::class)]
#[UseFactory(BusinessFactory::class)]
#[UsePolicy(BusinessPolicy::class)]
class Business extends Model implements Auditable
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory, RecordsAudit;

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

    public function auditName(): string
    {
        return (string) $this->business_name;
    }

    /** The match columns are worked out from the fields, so they say nothing new. */
    public function auditValues(array $values): array
    {
        return Arr::except($values, MatchKeys::COLUMNS);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
