<?php

namespace Modules\Dashboard\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Dashboard\Enums\AlertKind;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;

/** News about a sent proposal, shown inside the app only. */
class Alert extends Model
{
    protected $table = 'dashboard_alerts';

    protected $fillable = ['kind', 'unique_key', 'proposal_id', 'engagement_event_id'];

    protected function casts(): array
    {
        return ['kind' => AlertKind::class];
    }

    /** @return BelongsTo<SentProposal, $this> */
    public function sentProposal(): BelongsTo
    {
        return $this->belongsTo(SentProposal::class, 'proposal_id', 'proposal_id');
    }

    /** @return BelongsTo<EngagementEvent, $this> The booked meeting, if it is about one */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(EngagementEvent::class, 'engagement_event_id');
    }

    /** @return HasMany<AlertRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(AlertRead::class);
    }
}
