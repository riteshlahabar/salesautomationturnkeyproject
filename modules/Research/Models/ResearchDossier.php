<?php

namespace Modules\Research\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Audit\Contracts\Auditable;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Policies\ResearchDossierPolicy;

/** One version of what we know about a business. */
#[UsePolicy(ResearchDossierPolicy::class)]
class ResearchDossier extends Model implements Auditable
{
    use KeepsHistory;

    protected $fillable = [
        'business_id',
        'version',
        'status',
        'limitations',
        'failure_reason',
        'website_read_at',
        'website_colours',
        'facts_extracted_at',
        'analysed_at',
        'completed_at',
    ];

    public function auditType(): string
    {
        return 'Research';
    }

    public function auditName(): string
    {
        return "{$this->business->business_name} (version {$this->version})";
    }

    public function auditValues(array $values): array
    {
        return $values;
    }

    /** A finished version stays as it is. */
    protected function openFields(): array
    {
        return $this->getOriginal('completed_at') === null
            ? array_diff($this->getFillable(), ['business_id', 'version'])
            : [];
    }

    protected function casts(): array
    {
        return [
            'status' => DossierStatus::class,
            'limitations' => 'array',
            'website_read_at' => 'datetime',
            'website_colours' => 'array',
            'facts_extracted_at' => 'datetime',
            'analysed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return HasMany<ResearchSource, $this> */
    public function sources(): HasMany
    {
        return $this->hasMany(ResearchSource::class, 'dossier_id');
    }

    /** @return HasMany<ResearchClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(ResearchClaim::class, 'dossier_id');
    }

    /** @return HasMany<TechnologyOpportunity, $this> */
    public function opportunities(): HasMany
    {
        return $this->hasMany(TechnologyOpportunity::class, 'dossier_id');
    }

    /** @return HasOne<OpportunityScore, $this> */
    public function score(): HasOne
    {
        return $this->hasOne(OpportunityScore::class, 'dossier_id');
    }
}
