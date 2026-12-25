<?php

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Audit\Contracts\Auditable;

/** One answer of the AI, first or repaired, with its file. */
class DemoVersion extends Model implements Auditable
{
    use HasUuids, KeepsHistory;

    protected $fillable = [
        'version',
        'round',
        'repair_attempt',
        'content',
        'design',
        'file_path',
        'file_hash',
        'is_publishable',
    ];

    public function auditType(): string
    {
        return 'Demo';
    }

    public function auditName(): string
    {
        return "{$this->demo->business->business_name} (version {$this->version})";
    }

    public function auditValues(array $values): array
    {
        return $values;
    }

    /** The file and the test result are filled once. The look can only be added before there is a file. */
    protected function openFields(): array
    {
        $once = $this->getOriginal('file_path') === null ? ['design', 'file_path'] : ['file_path'];

        return array_filter([...$once, 'file_hash', 'is_publishable'], fn (string $field): bool => $this->getOriginal($field) === null);
    }

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'design' => 'array',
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
