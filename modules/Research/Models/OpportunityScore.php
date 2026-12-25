<?php

namespace Modules\Research\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\ScoreCategory;

/** Helps to rank businesses. It is not the chance that a business will buy. */
class OpportunityScore extends Model
{
    protected $fillable = [
        'dossier_id',
        'total',
        'category',
        'confidence',
        'explanation',
        'next_action',
        'is_qualified',
        'dimensions',
        'announced_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ScoreCategory::class,
            'confidence' => Confidence::class,
            'is_qualified' => 'boolean',
            'dimensions' => 'array',
            'announced_at' => 'datetime',
        ];
    }
}
