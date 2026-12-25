<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Solution\Models\Solution;
use Modules\Solution\Models\SolutionModule;

/** Which kinds of opportunity a solution answers, for its minimum price. Needs the modules to be loaded. */
class SolutionKinds
{
    /** @return list<OpportunityCategory> */
    public function ofMain(Solution $solution): array
    {
        return $this->ofNeeds($solution, $this->mainNeedKeys($solution));
    }

    /**
     * Only needs that nothing in the main solution answers: the module is then the whole answer, not a small addition.
     *
     * @return list<OpportunityCategory>
     */
    public function ofOptional(Solution $solution, SolutionModule $module): array
    {
        return $this->ofNeeds($solution, array_diff($module->need_keys, $this->mainNeedKeys($solution)));
    }

    /** @return list<string> */
    private function mainNeedKeys(Solution $solution): array
    {
        return $this->main($solution)->flatMap(fn (SolutionModule $module): array => $module->need_keys)->unique()->values()->all();
    }

    /** @return Collection<int, SolutionModule> */
    private function main(Solution $solution): Collection
    {
        return $solution->modules->where('is_optional', false)->toBase();
    }

    /**
     * @param  array<int, string>  $needKeys
     * @return list<OpportunityCategory>
     */
    private function ofNeeds(Solution $solution, array $needKeys): array
    {
        $ids = collect($solution->needs)->whereIn('key', $needKeys)->flatMap(fn (array $need): array => $need['opportunity_ids'])->unique();

        return $solution->dossier->opportunities
            ->whereIn('id', $ids)
            ->map(fn (TechnologyOpportunity $opportunity): OpportunityCategory => $opportunity->category)
            ->unique()
            ->values()
            ->all();
    }
}
