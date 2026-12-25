<?php

namespace Modules\Solution\Data;

use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Exceptions\WrongPricingSettings;
use Modules\Solution\Rules\PricingRules;

/** The cost settings of one moment. Wrong settings never give a price. */
final readonly class PricingRates
{
    /** @var array<string, int> */
    public array $values;

    /** @param  array<string, int>  $saved  By key; a missing one gets its starting value */
    public function __construct(array $saved = [])
    {
        $values = [];

        foreach (PricingKey::cases() as $key) {
            $values[$key->value] = $saved[$key->value] ?? $key->startingValue();
        }

        $errors = PricingRules::errors($values);

        if ($errors !== []) {
            throw new WrongPricingSettings('The cost settings are wrong. '.implode(' ', $errors));
        }

        $this->values = $values;
    }

    public function get(PricingKey $key): int
    {
        return $this->values[$key->value];
    }
}
