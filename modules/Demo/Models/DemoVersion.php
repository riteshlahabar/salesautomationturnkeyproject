<?php

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/** One answer of the AI, first or repaired, with its file. */
class DemoVersion extends Model
{
    use HasUuids;

    protected $fillable = [
        'version',
        'round',
        'repair_attempt',
        'content',
        'file_path',
        'file_hash',
        'is_publishable',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_publishable' => 'boolean',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /** Fully random, so one address says nothing about the next. */
    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return BelongsTo<Demo, $this> */
    public function demo(): BelongsTo
    {
        return $this->belongsTo(Demo::class);
    }

    /** @return HasMany<DemoTest, $this> */
    public function tests(): HasMany
    {
        return $this->hasMany(DemoTest::class);
    }

    /** @return HasOne<DemoTest, $this> */
    public function latestTest(): HasOne
    {
        return $this->hasOne(DemoTest::class)->latestOfMany();
    }
}
