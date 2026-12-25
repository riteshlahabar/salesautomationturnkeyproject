<?php

namespace Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Catalogue\Factories\MinimumPriceFactory;
use Modules\Catalogue\Policies\MinimumPricePolicy;

#[UseFactory(MinimumPriceFactory::class)]
#[UsePolicy(MinimumPricePolicy::class)]
class MinimumPrice extends Model implements Auditable
{
    /** @use HasFactory<MinimumPriceFactory> */
    use HasFactory, RecordsAudit;

    protected $fillable = [
        'solution',
        'minimum_price_paise',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    public function auditName(): string
    {
        return $this->solution;
    }

    protected function casts(): array
    {
        return [
            'minimum_price_paise' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
