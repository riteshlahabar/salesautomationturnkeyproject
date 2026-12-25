<?php

namespace Modules\Proposal\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Modules\Access\Models\User;
use Modules\Demo\Models\DemoVersion;
use Modules\Proposal\Data\Offer;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Data\ProposalInput;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Policies\ProposalPolicy;

/** One version, with everything it was made from. A change of any of it is a new version. */
#[UsePolicy(ProposalPolicy::class)]
class ProposalVersion extends Model
{
    private const array FIXED = [
        'proposal_id', 'version', 'solution_id', 'demo_version_id', 'offer', 'details',
        'essentials_price_paise', 'plus_price_paise', 'content', 'fields',
    ];

    protected $fillable = [
        'version',
        'status',
        'failure_reason',
        'solution_id',
        'demo_version_id',
        'offer',
        'details',
        'essentials_price_paise',
        'plus_price_paise',
        'content',
        'fields',
        'decided_by',
        'decided_at',
        'sent_back_reason',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $version): void {
            if ($version->getOriginal('content') !== null && $version->isDirty(self::FIXED)) {
                throw new LogicException('A written version of a proposal is never changed. Make a new one.');
            }
        });
    }

    /** @return BelongsTo<Proposal, $this> */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    /** @return BelongsTo<DemoVersion, $this> */
    public function demoVersion(): BelongsTo
    {
        return $this->belongsTo(DemoVersion::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function input(): ProposalInput
    {
        return new ProposalInput(Offer::fromArray($this->offer), $this->demo_version_id, $this->details);
    }

    public function writtenContent(): ?ProposalContent
    {
        return $this->content === null ? null : ProposalContent::fromArray($this->content);
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => VersionStatus::class,
            'offer' => 'array',
            'details' => 'array',
            'essentials_price_paise' => 'integer',
            'plus_price_paise' => 'integer',
            'content' => 'array',
            'fields' => 'array',
            'decided_at' => 'datetime',
        ];
    }
}
