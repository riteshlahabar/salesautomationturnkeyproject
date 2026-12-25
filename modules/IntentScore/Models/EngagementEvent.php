<?php

namespace Modules\IntentScore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One thing a visitor did. Texts come from the visitor's browser: always escape them on a screen. */
class EngagementEvent extends Model
{
    public const string PAGE_OPENED = 'page_opened';

    public const string MEETING_BOOKED = 'meeting_booked';

    protected $table = 'intentscore_events';

    protected $fillable = [
        'sent_proposal_id',
        'version',
        'portal_event_id',
        'type',
        'section',
        'label',
        'duration_ms',
        'booking_name',
        'booking_whatsapp',
        'booking_starts_at',
        'occurred_at',
        'announced_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_starts_at' => 'datetime',
            'occurred_at' => 'datetime',
            'announced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SentProposal, $this> */
    public function sentProposal(): BelongsTo
    {
        return $this->belongsTo(SentProposal::class);
    }
}
