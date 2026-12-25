<?php

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Enums\DemoStatus;
use Modules\Leads\Models\Business;
use Modules\Solution\Models\Solution;

/** The demo of one solution. */
class Demo extends Model
{
    use KeepsHistory;

    protected $fillable = [
        'solution_id',
        'business_id',
        'status',
        'round',
        'spec',
        'failure_reason',
    ];

    /** A new round starts the same demo again; its versions stay. */
    protected function openFields(): array
    {
        return ['status', 'round', 'spec', 'failure_reason'];
    }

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

    /** @return BelongsTo<Solution, $this> */
    public function solution(): BelongsTo
    {
        return $this->belongsTo(Solution::class);
    }

    /** @return HasMany<DemoVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(DemoVersion::class);
    }

    /** @return HasOne<DemoVersion, $this> */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(DemoVersion::class)->ofMany('version', 'max');
    }
}
