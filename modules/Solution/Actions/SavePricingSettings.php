<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Access\Models\User;
use Modules\Solution\Models\PricingSetting;
use Modules\Solution\Repositories\PricingSettingRepository;
use Modules\Solution\Rules\PricingRules;
use Modules\Solution\Services\PriceRights;

/** Changes one or more cost settings together. Prices that were given before stay as they are. */
class SavePricingSettings
{
    public function __construct(
        private readonly PriceRights $rights,
        private readonly PricingSettingRepository $settings,
    ) {}

    /**
     * @param  array<string, int>  $changes  By key of PricingKey: paise or whole percent
     *
     * @throws ValidationException with a message for each wrong setting
     */
    public function handle(User $administrator, array $changes): void
    {
        $this->rights->require($administrator);

        DB::transaction(function () use ($changes): void {
            $this->settings->addMissing();
            $saved = $this->settings->lockAll();
            $current = $saved->map(fn (PricingSetting $setting): int => $setting->value)->all();
            $errors = [
                ...array_fill_keys(array_keys(array_diff_key($changes, $current)), 'This setting does not exist.'),
                ...PricingRules::errors([...$current, ...$changes]),
            ];

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            foreach ($changes as $key => $value) {
                $saved[$key]->update(['value' => $value]);
            }
        });
    }
}
