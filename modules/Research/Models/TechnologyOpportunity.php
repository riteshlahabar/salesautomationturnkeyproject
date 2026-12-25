<?php

namespace Modules\Research\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\OpportunityCategory;

class TechnologyOpportunity extends Model
{
    use KeepsHistory;

    protected $fillable = [
        'dossier_id',
        'category',
        'title',
        'description',
        'rationale',
        'impact',
        'kind',
        'confidence',
        'evidence_claim_ids',
        'is_based_on_upload',
    ];

    protected function casts(): array
    {
        return [
            'category' => OpportunityCategory::class,
            'kind' => ClaimKind::class,
            'confidence' => Confidence::class,
            'evidence_claim_ids' => 'array',
            'is_based_on_upload' => 'boolean',
        ];
    }
}
