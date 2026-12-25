<?php

namespace Modules\Ai\Models;

use Illuminate\Database\Eloquent\Model;

class AiMonthlySpend extends Model
{
    protected $fillable = ['month', 'spent_nano_usd'];

    protected function casts(): array
    {
        return ['spent_nano_usd' => 'integer'];
    }
}
