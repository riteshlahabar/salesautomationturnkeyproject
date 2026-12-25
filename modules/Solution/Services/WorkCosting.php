<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Solution\Data\PricingRates;
use Modules\Solution\Data\WorkCost;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\Role;
use Modules\Solution\Models\SolutionModule;

/** Hours x role cost + server + third-party services. */
class WorkCosting
{
    /** @param  Collection<int, SolutionModule>  $modules */
    public function forMain(Collection $modules, PricingRates $rates): WorkCost
    {
        return $this->cost($modules, $rates, $rates->get(PricingKey::Server), $this->thirdParties($modules)->count());
    }

    /**
     * No server cost, and no cost for a service that the main solution already pays for.
     *
     * @param  Collection<int, SolutionModule>  $mainModules
     */
    public function forOptional(SolutionModule $module, Collection $mainModules, PricingRates $rates): WorkCost
    {
        $own = collect([$module]);
        $extra = $this->thirdParties($own)->diff($this->thirdParties($mainModules));

        return $this->cost($own, $rates, 0, $extra->count());
    }

    /** @param  Collection<int, SolutionModule>  $modules */
    private function cost(Collection $modules, PricingRates $rates, int $serverPaise, int $thirdParties): WorkCost
    {
        $hours = [];
        $costs = [];

        foreach (Role::cases() as $role) {
            $hours[$role->value] = (int) $modules->sum(fn (SolutionModule $module): int => $module->hours[$role->value]);
            $costs[$role->value] = $hours[$role->value] * $rates->get($role->hourCost());
        }

        return new WorkCost($hours, $costs, $serverPaise, $thirdParties * $rates->get(PricingKey::ThirdParty));
    }

    /**
     * @param  Collection<int, SolutionModule>  $modules
     * @return Collection<int, string> Each outside service once
     */
    private function thirdParties(Collection $modules): Collection
    {
        return $modules->toBase()
            ->flatMap(fn (SolutionModule $module): array => array_column($module->integrations, 'name'))
            ->map(fn (string $name): string => Str::lower(trim($name)))
            ->unique()
            ->values();
    }
}
