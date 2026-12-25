<?php

namespace Modules\Demo\Design;

use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Leads\Models\Business;
use Modules\Research\Services\WebsiteColours;
use Modules\Shared\Support\Colour;

/** Chooses the look by rule, never by the AI: the same business and solution always get the same one. */
class DesignChooser
{
    /** Below this against white, a colour is a background and not a brand, when there is a stronger one. */
    private const LEAST_CONTRAST = 1.2;

    /** Closer than this, the second colour adds nothing. */
    private const LEAST_DISTANCE = 90;

    public function __construct(private readonly WebsiteColours $website) {}

    /** The look a version was made with; a version from before looks were kept has none and gets the one of now. */
    public function of(Demo $demo, DemoVersion $version): Design
    {
        return $version->design === null ? $this->choose($demo->business, $demo->demoSpec()) : Design::fromArray($version->design);
    }

    public function choose(Business $business, DemoSpec $spec): Design
    {
        $trade = Trade::of($business->business_type);
        $solution = SolutionKind::of($spec->kinds);
        $own = $this->ownColours($business->id);
        [$brand, $accent] = $own ?? array_map(Colour::parse(...), $this->turn($trade->colours(), $business->id));

        return new Design($this->style($trade, $solution, count($spec->screens), $business->id), $brand, $accent, $own !== null, $trade, $solution);
    }

    private function style(Trade $trade, SolutionKind $solution, int $screens, int $businessId): Style
    {
        if ($screens > Style::MOST_ON_TOP) {
            return $trade->isIndustrial() || $solution === SolutionKind::Office ? Style::Office : Style::Care;
        }

        $fitting = match ($solution) {
            SolutionKind::Shopfront => $trade->isIndustrial() ? [Style::Workshop, Style::Storefront] : [Style::Storefront, Style::Studio],
            SolutionKind::Portal => $trade->isIndustrial() ? [Style::Workshop, Style::Care] : [Style::Care, Style::Studio],
            SolutionKind::Office => $trade->isIndustrial() ? [Style::Office, Style::Workshop] : [Style::Office, Style::Care],
        };

        // Halved, so that style and colours do not always change together.
        return $this->turn($fitting, intdiv($businessId, 2));
    }

    /** @return array{Colour, Colour}|null Null without a usable colour */
    private function ownColours(int $businessId): ?array
    {
        // Read again as strict values: they come from a website.
        $colours = array_values(array_filter(array_map(Colour::parse(...), $this->website->ofBusiness($businessId))));

        if ($colours === []) {
            return null;
        }

        $white = Colour::parse('#ffffff');
        $brand = collect($colours)->first(fn (Colour $colour): bool => $colour->contrast($white) >= self::LEAST_CONTRAST, $colours[0]);
        $accent = collect($colours)->first(fn (Colour $colour): bool => $colour->distance($brand) >= self::LEAST_DISTANCE, $brand);

        return [$brand, $accent];
    }

    /**
     * Neighbours in the list of businesses get different ones.
     *
     * @template T
     *
     * @param  list<T>  $choices
     * @return T
     */
    private function turn(array $choices, int $number): mixed
    {
        return $choices[$number % count($choices)];
    }
}
