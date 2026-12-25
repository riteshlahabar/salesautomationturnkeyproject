<?php

namespace Modules\Proposal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Access\Models\User;
use Modules\Proposal\Enums\LostReason;
use Modules\Proposal\Enums\ProposalOutcome;

/** Won or lost. Only RecordResult changes it, so every change is in the audit log. */
class ProposalResult extends Model
{
    protected $fillable = [
        'outcome',
        'deal_value_paise',
        'advance_paise',
        'lost_reason',
        'note',
        'decided_at',
        'recorded_by',
    ];

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return array<string, mixed> What a person typed, for the audit log */
    public function recordedValues(): array
    {
        return array_filter(
            $this->only(['outcome', 'deal_value_paise', 'advance_paise', 'lost_reason', 'note']),
            fn (mixed $value): bool => $value !== null,
        );
    }

    protected function casts(): array
    {
        return [
            'outcome' => ProposalOutcome::class,
            'deal_value_paise' => 'integer',
            'advance_paise' => 'integer',
            'lost_reason' => LostReason::class,
            'decided_at' => 'datetime',
        ];
    }
}
