<?php

namespace Modules\IntentScore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\IntentScore\Enums\IntentLevel;

/** A proposal in the portal. "proposal_id" is the id in the Proposal module. */
class SentProposal extends Model
{
    protected $table = 'intentscore_proposals';

    protected $fillable = [
        'proposal_id',
        'external_id',
        'portal_id',
        'reference',
        'url',
        'failure_reason',
        'intent_score',
        'intent_level',
        'visits',
        'repeat_visits',
        'active_seconds',
        'section_seconds',
        'cta_clicks',
        'bookings',
        'last_activity_at',
        'newest_event_id',
        'refreshed_event_id',
        'high_interest_announced_at',
    ];

    protected function casts(): array
    {
        return [
            'intent_level' => IntentLevel::class,
            'section_seconds' => 'array',
            'last_activity_at' => 'datetime',
            'high_interest_announced_at' => 'datetime',
        ];
    }

    /** @return HasMany<SentVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(SentVersion::class);
    }

    /** @return HasOne<SentVersion, $this> The version the client sees now, and since when */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(SentVersion::class)->ofMany('version', 'max');
    }

    /** @return HasMany<EngagementEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(EngagementEvent::class);
    }
}
