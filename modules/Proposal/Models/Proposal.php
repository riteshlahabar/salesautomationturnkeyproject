<?php

namespace Modules\Proposal\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Audit\Contracts\Auditable;
use Modules\IntentScore\Models\SentProposal;
use Modules\Leads\Models\Business;
use Modules\Proposal\Policies\ProposalPolicy;

/** The proposal of one business. Everything that changes is in its versions. */
#[UsePolicy(ProposalPolicy::class)]
class Proposal extends Model implements Auditable
{
    use KeepsHistory;

    protected $fillable = ['business_id'];

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return HasMany<ProposalVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ProposalVersion::class);
    }

    /** @return HasOne<ProposalVersion, $this> */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(ProposalVersion::class)->ofMany('version', 'max');
    }

    /** @return HasOne<SentProposal, $this> The link and the sent versions, kept by the IntentScore module */
    public function sent(): HasOne
    {
        return $this->hasOne(SentProposal::class);
    }

    /** @return HasOne<ProposalResult, $this> Won or lost, when a person has recorded it */
    public function result(): HasOne
    {
        return $this->hasOne(ProposalResult::class);
    }

    /** At least one version arrived in the portal. */
    public function isSent(): bool
    {
        return $this->sent !== null && $this->sent->versions->isNotEmpty();
    }

    public function auditType(): string
    {
        return 'Proposal';
    }

    public function auditName(): string
    {
        return $this->business->business_name;
    }

    public function auditValues(array $values): array
    {
        return $values;
    }
}
