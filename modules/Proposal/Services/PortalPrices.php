<?php

namespace Modules\Proposal\Services;

use Modules\Proposal\Data\Offer;

/**
 * The one rule for the two prices of the portal. The user still has to confirm it, so change it only here:
 * essentials is the main solution, plus is the main solution with all optional extras.
 */
class PortalPrices
{
    public function essentials(Offer $offer): int
    {
        return $offer->pricePaise;
    }

    public function plus(Offer $offer): int
    {
        return $offer->pricePaise + array_sum(array_column($offer->optionalModules, 'price_paise'));
    }
}
