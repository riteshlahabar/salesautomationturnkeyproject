<?php

namespace Modules\Solution\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Audit\Contracts\Auditable;
use Modules\Leads\Models\Business;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\Complexity;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Policies\SolutionPolicy;

/**
 * One version of what we offer a business, made from one research dossier. Internal: use ClientView for the client.
 */
#[UsePolicy(SolutionPolicy::class)]
class Solution extends Model implements Auditable
{
    use KeepsHistory;

    protected $fillable = [
        'business_id',
        'dossier_id',
        'version',
        'status',
        'status_reason',
        'title',
        'summary',
        'complexity',
        'complexity_reason',
        'needs',
        'impacts',
        'risks',
        'assumptions',
        'flags',
        'demo',
        'minimum_price_ids',
        'chosen_minimum_price_id',
        'designed_at',
        'announced_at',
    ];

    protected $attributes = [
        'needs' => '[]',
        'impacts' => '[]',
        'risks' => '[]',
        'assumptions' => '[]',
        'flags' => '[]',
        'minimum_price_ids' => '[]',
    ];

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return BelongsTo<ResearchDossier, $this> */
    public function dossier(): BelongsTo
    {
        return $this->belongsTo(ResearchDossier::class);
    }

    /** @return HasMany<SolutionModule, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(SolutionModule::class)->orderBy('id');
    }

    /** @return HasMany<PriceCalculation, $this> */
    public function calculations(): HasMany
    {
        return $this->hasMany(PriceCalculation::class)->orderBy('id');
    }

    /** @return HasOne<PriceCalculation, $this> The price that counts now */
    public function currentPrice(): HasOne
    {
        return $this->hasOne(PriceCalculation::class)->latestOfMany();
    }

    /** There is no title before the AI has answered. */
    public function displayTitle(): string
    {
        return $this->title ?? "Solution for {$this->business->business_name}";
    }

    public function auditType(): string
    {
        return 'Solution';
    }

    public function auditName(): string
    {
        return "{$this->displayTitle()} (version {$this->version})";
    }

    public function auditValues(array $values): array
    {
        return $values;
    }

    /** A design stays as it was made; its status, price choice and announcement go on. */
    protected function openFields(): array
    {
        return $this->getOriginal('designed_at') === null
            ? array_diff($this->getFillable(), ['business_id', 'dossier_id', 'version'])
            : ['status', 'status_reason', 'chosen_minimum_price_id', 'announced_at'];
    }

    protected function casts(): array
    {
        return [
            'status' => SolutionStatus::class,
            'complexity' => Complexity::class,
            'needs' => 'array',
            'impacts' => 'array',
            'risks' => 'array',
            'assumptions' => 'array',
            'flags' => 'array',
            'demo' => 'array',
            'minimum_price_ids' => 'array',
            'designed_at' => 'datetime',
            'announced_at' => 'datetime',
        ];
    }
}
