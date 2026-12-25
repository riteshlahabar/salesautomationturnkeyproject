<?php

namespace Modules\Solution\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Solution\Enums\CalculationKind;

/** One line of the price history, with everything it was worked out from. The newest one counts. Internal. */
class PriceCalculation extends Model
{
    public const null UPDATED_AT = null;

    protected $fillable = [
        'solution_id',
        'kind',
        'user_id',
        'reason',
        'old_price_paise',
        'price_paise',
        'target_close_paise',
        'negotiation_low_paise',
        'minimum_price_id',
        'minimum_price_paise',
        'cost_paise',
        'gross_margin_paise',
        'gross_margin_basis_points',
        'cost_parts',
        'milestones',
        'optional_modules',
        'assumptions',
        'settings',
    ];

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('The price history can only be added to.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    protected function casts(): array
    {
        return [
            'kind' => CalculationKind::class,
            'old_price_paise' => 'integer',
            'price_paise' => 'integer',
            'target_close_paise' => 'integer',
            'negotiation_low_paise' => 'integer',
            'minimum_price_paise' => 'integer',
            'cost_paise' => 'integer',
            'gross_margin_paise' => 'integer',
            'gross_margin_basis_points' => 'integer',
            'cost_parts' => 'array',
            'milestones' => 'array',
            'optional_modules' => 'array',
            'assumptions' => 'array',
            'settings' => 'array',
        ];
    }
}
