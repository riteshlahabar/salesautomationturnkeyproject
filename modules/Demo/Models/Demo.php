<?php

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Enums\DemoStatus;
use Modules\Leads\Models\Business;

/** The demo of one solution. */
class Demo extends Model
{
    protected $fillable = [
        'solution_id',
        'business_id',
        'status',
        'round',
        'spec',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => DemoStatus::class,
            'spec' => 'array',
        ];
    }

    public function demoSpec(): DemoSpec
    {
        return new DemoSpec(...$this->spec);
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return HasMany<DemoVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(DemoVersion::class);
    }
}
