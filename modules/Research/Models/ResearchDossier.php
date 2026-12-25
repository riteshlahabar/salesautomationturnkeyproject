<?php

namespace Modules\Research\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Policies\ResearchDossierPolicy;

/** One version of what we know about a business. */
#[UsePolicy(ResearchDossierPolicy::class)]
class ResearchDossier extends Model
{
    protected $fillable = [
        'business_id',
        'version',
        'status',
        'limitations',
        'failure_reason',
        'website_read_at',
        'facts_extracted_at',
        'analysed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DossierStatus::class,
            'limitations' => 'array',
            'website_read_at' => 'datetime',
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
