<?php

namespace Modules\Research\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\DossierSection;
use Modules\Research\Enums\Topic;

class ResearchClaim extends Model
{
    use KeepsHistory;

    protected $fillable = [
        'dossier_id',
        'source_id',
        'section',
        'topic',
        'statement',
        'kind',
        'confidence',
        'quote',
        'evidence_claim_ids',
        'is_based_on_upload',
        'is_conflicting',
        'downgrade_reason',
    ];

    protected $attributes = ['evidence_claim_ids' => '[]'];

    /** Set by the analysis, which comes after the facts. */
    protected function openFields(): array
    {
        return ['is_conflicting'];
    }

    protected function casts(): array
    {
        return [
            'section' => DossierSection::class,
            'topic' => Topic::class,
            'kind' => ClaimKind::class,
            'confidence' => Confidence::class,
            'evidence_claim_ids' => 'array',
            'is_based_on_upload' => 'boolean',
            'is_conflicting' => 'boolean',
        ];
    }

    /** @return BelongsTo<ResearchSource, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ResearchSource::class);
    }

    /** Competitors are compared only on facts from a page that we read. */
    public function isCompetitorFact(): bool
    {
        return $this->topic === Topic::Competitor && $this->kind === ClaimKind::VerifiedFact;
    }
}
