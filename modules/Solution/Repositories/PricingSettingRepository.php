<?php

namespace Modules\Solution\Repositories;

use Illuminate\Support\Collection;
use Modules\Solution\Data\PricingRates;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Models\PricingSetting;

class PricingSettingRepository
{
    /** Uses the starting value for a setting that is not in the table yet. */
    public function rates(): PricingRates
    {
        return new PricingRates($this->saved());
    }

    /** @return array<string, int> By key, not checked, so that wrong settings can still be opened and corrected */
    public function saved(): array
    {
        return PricingSetting::query()->toBase()->pluck('value', 'key')->map(fn (mixed $value): int => (int) $value)->all();
    }

    /** A value that exists is never changed. */
    public function addMissing(): void
    {
        PricingSetting::query()->insertOrIgnore(array_map(fn (PricingKey $key): array => [
            'key' => $key->value,
            'value' => $key->startingValue(),
            'created_at' => now(),
            'updated_at' => now(),
        ], PricingKey::cases()));
    }

    /** @return Collection<string, PricingSetting> By key, locked until the transaction ends */
    public function lockAll(): Collection
    {
        return PricingSetting::query()->orderBy('id')->lockForUpdate()->get()
            ->keyBy(fn (PricingSetting $setting): string => $setting->key->value);
    }
}
