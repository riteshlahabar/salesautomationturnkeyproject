<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Data\ClientSolution;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;
use Modules\Solution\Models\SolutionModule;

/** The only way a solution leaves for a proposal. Every field is picked by name, so new internal fields stay inside. */
class ClientView
{
    private const array IMPACT = ['measure', 'baseline', 'assumptions', 'method', 'range', 'limitations', 'confidence'];

    public function forSolution(int $solutionId): ClientSolution
    {
        $solution = Solution::query()->with(['modules', 'currentPrice'])->findOrFail($solutionId);

        if ($solution->status !== SolutionStatus::Ready) {
            throw new ActionRefused('This solution has no price yet.');
        }

        $price = $solution->currentPrice;
        [$optional, $main] = $solution->modules->toBase()->partition(fn (SolutionModule $module): bool => $module->is_optional);
        $optionalPrices = array_column($price->optional_modules, 'price_paise', 'module_id');

        return new ClientSolution(
            $solution->id,
            $solution->business_id,
            $solution->version,
            $solution->title,
            $solution->summary,
            $this->needs($solution, $main),
            $main->map(fn (SolutionModule $module): array => $module->only(['name', 'description']))->values()->all(),
            $optional->map(fn (SolutionModule $module): array => [
                ...$module->only(['name', 'description']),
                'price_paise' => $optionalPrices[$module->id],
            ])->values()->all(),
            array_map(fn (array $impact): array => Arr::only($impact, self::IMPACT), $solution->impacts),
            $price->price_paise,
            array_map(fn (array $milestone): array => Arr::only($milestone, ['name', 'percent', 'amount_paise']), $price->milestones),
        );
    }

    /**
     * Only needs that the main solution answers.
     *
     * @param  Collection<int, SolutionModule>  $main
     * @return list<array{title: string, description: string}>
     */
    private function needs(Solution $solution, Collection $main): array
    {
        $answered = $main->flatMap(fn (SolutionModule $module): array => $module->need_keys)->all();

        return collect($solution->needs)
            ->whereIn('key', $answered)
            ->map(fn (array $need): array => Arr::only($need, ['title', 'description']))
            ->values()
            ->all();
    }
}
