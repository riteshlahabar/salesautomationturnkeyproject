<?php

namespace Modules\Solution\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\Service;
use Modules\Solution\Enums\Fit;

class SolutionModule extends Model
{
    use KeepsHistory;

    protected $fillable = [
        'solution_id',
        'is_optional',
        'name',
        'description',
        'need_keys',
        'fit',
        'fit_note',
        'service_id',
        'component_id',
        'integrations',
        'hours',
        'minimum_price_ids',
    ];

    protected $attributes = [
        'is_optional' => false,
        'integrations' => '[]',
        'minimum_price_ids' => '[]',
    ];

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<Component, $this> */
    public function component(): BelongsTo
    {
        return $this->belongsTo(Component::class);
    }

    protected function casts(): array
    {
        return [
            'is_optional' => 'boolean',
            'need_keys' => 'array',
            'fit' => Fit::class,
            'integrations' => 'array',
            'hours' => 'array',
            'minimum_price_ids' => 'array',
        ];
    }
}
