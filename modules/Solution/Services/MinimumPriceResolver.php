<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Shared\Support\Money;
use Modules\Solution\Data\MinimumPriceChoice;

/**
 * Decides which minimum price holds. The AI only suggests rows; this class also looks at the kind of
 * need that is answered, so a wrong or tricked suggestion cannot pull the price down.
 */
class MinimumPriceResolver
{
    /**
     * @param  Collection<int, MinimumPrice>  $active  By id
     * @param  list<int>  $suggestedIds  Suggested by the AI
     * @param  list<OpportunityCategory>  $kinds  What the solution answers
     */
    public function resolve(Collection $active, array $suggestedIds, array $kinds): MinimumPriceChoice
    {
        $active = $active->toBase();
        $suggested = $this->highest($active->only($suggestedIds));
        $rowsByKind = collect($kinds)
            ->map(fn (OpportunityCategory $kind): Collection => $this->rowsFor($kind, $active))
            ->filter(fn (Collection $rows): bool => $rows->isNotEmpty());

        if ($suggested === null) {
            $highest = $this->highest($rowsByKind->flatten(1));

            return $highest === null
                ? new MinimumPriceChoice(null, 'No active minimum price in the catalogue fits this solution.')
                : $this->choice($highest, 'No minimum price was suggested, so the highest one for this kind of solution is used');
        }

        $needed = $this->highest($rowsByKind->map(fn (Collection $rows): MinimumPrice => $rows->sortBy('minimum_price_paise')->first()));

        return $needed !== null && $needed->minimum_price_paise > $suggested->minimum_price_paise
            ? $this->choice($needed, "This kind of solution needs a higher minimum price than \"{$suggested->solution}\", so another one is used")
            : $this->choice($suggested, 'The highest matching minimum price is used');
    }

    private function choice(MinimumPrice $price, string $why): MinimumPriceChoice
    {
        return new MinimumPriceChoice($price, "{$why}: \"{$price->solution}\", ".Money::format($price->minimum_price_paise).'.');
    }

    /** @param  Collection<int, MinimumPrice>  $prices */
    private function highest(Collection $prices): ?MinimumPrice
    {
        return $prices->sortByDesc('minimum_price_paise')->first();
    }

    /**
     * @param  Collection<int, MinimumPrice>  $active
     * @return Collection<int, MinimumPrice> Rows whose name says this kind of solution
     */
    private function rowsFor(OpportunityCategory $kind, Collection $active): Collection
    {
        $words = $this->words($kind);

        return $words === null
            ? collect()
            : $active->filter(fn (MinimumPrice $price): bool => preg_match("/(?<![a-z])(?:{$words})(?![a-z])/i", $price->solution) === 1);
    }

    /** Names are typed by the user, so this can only be a best effort. Portals have no row of their own. */
    private function words(OpportunityCategory $kind): ?string
    {
        return match ($kind) {
            OpportunityCategory::Website => 'websites?',
            OpportunityCategory::Ecommerce => 'e[- ]?commerce',
            OpportunityCategory::AndroidApp => 'android',
            OpportunityCategory::IosApp => 'ios',
            OpportunityCategory::Crm => 'crm',
            OpportunityCategory::Erp => 'erp',
            OpportunityCategory::BusinessAutomation, OpportunityCategory::WorkflowManagement => 'automation',
            OpportunityCategory::Marketplace, OpportunityCategory::Saas, OpportunityCategory::AiSystem,
            OpportunityCategory::IndustrySystem, OpportunityCategory::BespokePlatform => 'bespoke',
            OpportunityCategory::CustomerPortal, OpportunityCategory::DealerPortal, OpportunityCategory::SupplierPortal => null,
        };
    }
}
