<?php

namespace Modules\Ai\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Ai\Enums\AiCallStatus;

/** One charged question to the AI. Money is in nano-USD: 1,000,000,000 = 1 US dollar. */
class AiUsage extends Model
{
    protected $fillable = [
        'month',
        'task',
        'provider',
        'model',
        'prompt_version',
        'status',
        'input_tokens',
        'output_tokens',
        'cost_nano_usd',
        'duration_ms',
        'retries',
        'error',
        'business_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => AiCallStatus::class,
            'cost_nano_usd' => 'integer',
        ];
    }
}
