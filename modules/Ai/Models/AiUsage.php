<?php

namespace Modules\Ai\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Ai\Enums\AiCallStatus;
use Modules\Audit\Concerns\KeepsHistory;

/** One charged question to the AI. Money is in nano-USD: 1,000,000,000 = 1 US dollar. */
class AiUsage extends Model
{
    use KeepsHistory;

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

    /** A run gets its result once. */
    protected function openFields(): array
    {
        return $this->getOriginal('status') === AiCallStatus::Running ? $this->getFillable() : [];
    }

    protected function casts(): array
    {
        return [
            'status' => AiCallStatus::class,
            'cost_nano_usd' => 'integer',
        ];
    }
}
