<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Solution\Data\ActiveCatalogue;
use Modules\Solution\Data\CheckedDesign;
use Modules\Solution\Data\Flags;
use Modules\Solution\Enums\FlagKind;
use Modules\Solution\Support\Reference;

/** Turns the AI's answer into a design that we can stand behind. Nothing from the AI is saved unchecked. */
class DesignChecker
{
    private const int MOST_MODULES = 12;

    private const int MOST_OPTIONAL = 5;

    public function __construct(
        private readonly NeedChecker $needs,
        private readonly ModuleChecker $modules,
        private readonly ImpactChecker $impacts,
        private readonly DemoChecker $demo,
        private readonly ClientText $text,
        private readonly ClientName $name,
    ) {}

    /**
     * @param  array<string, mixed>  $answer
     * @param  Collection<int, ResearchClaim>  $claims  By id
     * @param  Collection<int, TechnologyOpportunity>  $opportunities  By id
     */
    public function check(array $answer, ResearchDossier $dossier, Collection $claims, Collection $opportunities, ActiveCatalogue $catalogue): CheckedDesign
    {
        $flags = new Flags;

        if ($catalogue->services->isEmpty() && $catalogue->components->isEmpty()) {
            $flags->add(FlagKind::EmptyCatalogue, 'The catalogue has no active services or components, so every module counts as new work.');
        }

        $needs = $this->needs->check($answer['needs'], $claims, $opportunities, $flags);
        $modules = $this->modules($answer, array_column($needs, 'key'), $catalogue, $flags);
        $main = array_values(array_filter($modules, fn (array $module): bool => ! $module['is_optional']));
        $title = $this->name->clean($answer['title'], 200) ?: Str::limit("Solution for {$dossier->business->business_name}", 200);
        $summary = $this->text->clean($answer['summary'], 2000);

        foreach (array_slice($answer['unrealistic_features'], 0, 10) as $feature) {
            $flags->add(FlagKind::UnrealisticFeature, mb_substr("{$feature['feature']}: {$feature['reason']}", 0, 500));
        }

        return new CheckedDesign([
            'title' => $title,
            'summary' => $summary,
            'complexity' => $answer['complexity'],
            'complexity_reason' => mb_substr($answer['complexity_reason'], 0, 1000),
            'needs' => $needs,
            'impacts' => $this->impacts->check($answer['impacts'], $claims),
            'risks' => array_slice($answer['risks'], 0, 10),
            'assumptions' => array_slice($answer['assumptions'], 0, 15),
            'minimum_price_ids' => $this->minimumPriceIds($answer['minimum_prices'], $catalogue, 'The solution', $flags),
            'demo' => $this->demo->check($answer['demo'], $main, $title, $summary),
            'flags' => $flags->all(),
        ], $modules);
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  list<string>  $needKeys
     * @return list<array<string, mixed>>
     */
    private function modules(array $answer, array $needKeys, ActiveCatalogue $catalogue, Flags $flags): array
    {
        $modules = [];
        $optional = array_slice($answer['optional_modules'], 0, self::MOST_OPTIONAL);

        foreach (array_slice($answer['modules'], self::MOST_MODULES) as $module) {
            $flags->add(FlagKind::LeftOut, 'Too many modules, so this one was left out: '.Str::limit($module['name'], 150));
        }

        foreach (array_slice($answer['modules'], 0, self::MOST_MODULES) as $module) {
            $checked = $this->module($module, count($modules) + 1, $needKeys, $catalogue, $flags);
            $hasNeed = $checked['need_keys'] !== [];

            if (! $hasNeed) {
                $flags->add(FlagKind::LeftOut, "{$checked['name']}: it answers no proven need, so it is optional and not in the main price.");
            }

            $modules[] = [...$checked, 'is_optional' => ! $hasNeed];
        }

        foreach ($optional as $module) {
            $checked = $this->module($module, count($modules) + 1, $needKeys, $catalogue, $flags);
            $prices = $this->minimumPriceIds($module['minimum_prices'], $catalogue, $checked['name'], $flags);
            $modules[] = [...$checked, 'is_optional' => true, 'minimum_price_ids' => $prices];
        }

        // Without work there is nothing to put a price on.
        return array_values(array_filter(
            $modules,
            fn (array $module): bool => ! $module['is_optional'] || array_sum($module['hours']) > 0,
        ));
    }

    /**
     * @param  array<string, mixed>  $module
     * @param  list<string>  $needKeys
     * @return array<string, mixed>
     */
    private function module(array $module, int $number, array $needKeys, ActiveCatalogue $catalogue, Flags $flags): array
    {
        $keys = array_values(array_unique(array_intersect(array_map($this->needs->key(...), $module['needs']), $needKeys)));

        return $this->modules->check($module, "Module {$number}", $keys, $catalogue, $flags);
    }

    /**
     * @param  list<string>  $references
     * @return list<int>
     */
    private function minimumPriceIds(array $references, ActiveCatalogue $catalogue, string $name, Flags $flags): array
    {
        $ids = Reference::readAll('P', $references);
        $known = array_values(array_filter($ids, $catalogue->minimumPrices->has(...)));

        if (count($known) < count(array_unique($references))) {
            $flags->add(FlagKind::RefusedId, "{$name}: a minimum price that is not in the catalogue or is switched off was refused.");
        }

        return $known;
    }
}
