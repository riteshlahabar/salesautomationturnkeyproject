<?php

namespace Modules\Proposal\Checks;

use Modules\Proposal\Data\Offer;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\Freshness;
use Modules\Proposal\Services\PortalPrices;

/** Prices and scope are those of the solution as it is now, and no text promises more. */
class PriceAndScopeCheck implements ProposalCheck
{
    private const string MONEY = '/₹|\b(?:rs|inr)\b\.?|\brupees?\b|\d\s*(?:lakhs?|lacs?|crores?)\b|\d\s*\/-|\bdiscounts?\b|\bfree of (?:cost|charge)\b/iu';

    public function __construct(
        private readonly Freshness $freshness,
        private readonly PortalPrices $prices,
    ) {}

    public function label(): string
    {
        return 'Price and scope are the same as in the solution';
    }

    public function problems(ProposalVersion $version, ProposalContent $content): array
    {
        $offer = $version->input()->offer;
        $problems = [
            $this->freshness->problem($version),
            $version->essentials_price_paise === $this->prices->essentials($offer) && $version->plus_price_paise === $this->prices->plus($offer)
                ? null
                : 'The prices for the portal are not the prices of the solution.',
        ];

        foreach ($content->texts() as $text) {
            $problems[] = preg_match(self::MONEY, $text) === 1 ? "A text speaks about money: \"{$text}\"" : null;
        }

        return [...array_values(array_filter($problems)), ...$this->promisedExtras($offer, $content)];
    }

    /** @return list<string> */
    private function promisedExtras(Offer $offer, ProposalContent $content): array
    {
        $included = implode("\n", array_column($offer->modules, 'name'));
        $texts = implode("\n", [$content->solution, ...$content->benefits]);
        $extras = array_filter(
            array_column($offer->optionalModules, 'name'),
            fn (string $name): bool => mb_stripos($texts, $name) !== false && mb_stripos($included, $name) === false,
        );

        return array_values(array_map(fn (string $name): string => "A text promises \"{$name}\", which is an optional extra.", $extras));
    }
}
