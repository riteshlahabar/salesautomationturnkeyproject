<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Support\Money;
use Modules\Solution\Enums\CalculationKind;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\CatalogueRepository;
use Modules\Solution\Repositories\PricingSettingRepository;
use Modules\Solution\Repositories\SolutionRepository;
use Modules\Solution\Services\MinimumPriceFinder;
use Modules\Solution\Services\PriceCalculator;
use Modules\Solution\Services\PriceRights;

/** An administrator sets the price. The old price stays in the history, and nobody goes below the minimum. */
class OverridePrice
{
    public function __construct(
        private readonly PriceRights $rights,
        private readonly SolutionRepository $solutions,
        private readonly CatalogueRepository $catalogue,
        private readonly PricingSettingRepository $settings,
        private readonly MinimumPriceFinder $minimumPrice,
        private readonly PriceCalculator $calculator,
        private readonly AuditRecorder $audit,
    ) {}

    /**
     * @throws ActionRefused when it is not allowed
     * @throws ValidationException for "price" or "reason"
     */
    public function handle(User $administrator, int $solutionId, int $pricePaise, string $reason): PriceCalculation
    {
        $this->rights->require($administrator);
        $reason = $this->validReason($reason);

        return DB::transaction(function () use ($administrator, $solutionId, $pricePaise, $reason): PriceCalculation {
            $solution = $this->solutions->lock($solutionId);
            $current = $solution->currentPrice()->first()
                ?? throw new ActionRefused('This solution has no price yet.');
            $minimum = $this->currentMinimum($solution);
            $minimumPaise = $minimum->minimum_price_paise ?? $current->minimum_price_paise;
            $this->requireValidPrice($pricePaise, $minimumPaise);
            $rates = $this->settings->rates();

            $override = $solution->calculations()->create([
                ...$current->only(['cost_paise', 'cost_parts', 'optional_modules', 'assumptions']),
                ...$this->calculator->terms($pricePaise, $current->cost_paise, $minimumPaise, $rates)->toArray(),
                'kind' => CalculationKind::Override,
                'user_id' => $administrator->id,
                'reason' => $reason,
                'old_price_paise' => $current->price_paise,
                'minimum_price_id' => $minimum->id ?? $current->minimum_price_id,
                'minimum_price_paise' => $minimumPaise,
                'settings' => $rates->values,
            ]);

            $this->audit->change(
                AuditAction::PriceChanged,
                $solution,
                ['price_paise' => $current->price_paise],
                ['price_paise' => $pricePaise, 'reason' => $reason],
            );

            return $override;
        });
    }

    /** As the catalogue is now. Null when the row is switched off; the saved minimum then still holds. */
    private function currentMinimum(Solution $solution): ?MinimumPrice
    {
        return $this->minimumPrice->for($solution, $this->catalogue->active()->minimumPrices)->price;
    }

    private function validReason(string $reason): string
    {
        $reason = trim($reason);

        return match (true) {
            $reason === '' => throw ValidationException::withMessages(['reason' => 'Write the reason for the new price.']),
            mb_strlen($reason) > 500 => throw ValidationException::withMessages(['reason' => 'The reason can be at most 500 characters.']),
            default => $reason,
        };
    }

    private function requireValidPrice(int $pricePaise, int $minimumPaise): void
    {
        $error = match (true) {
            $pricePaise < max(1, $minimumPaise) => 'The price cannot be below the minimum price of '.Money::format($minimumPaise).'.',
            $pricePaise > Money::MAX_PAISE => 'The price is too large.',
            $pricePaise % 100 !== 0 => 'The price must be in whole rupees.',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['price' => $error]);
        }
    }
}
