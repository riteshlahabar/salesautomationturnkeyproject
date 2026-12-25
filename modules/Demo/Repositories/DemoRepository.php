<?php

namespace Modules\Demo\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Design\Design;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoTest;
use Modules\Demo\Models\DemoVersion;

class DemoRepository
{
    public function forSolution(int $solutionId): ?Demo
    {
        return Demo::query()->where('solution_id', $solutionId)->first();
    }

    /** Call it inside a transaction. */
    public function lock(int $demoId): ?Demo
    {
        return Demo::query()->lockForUpdate()->find($demoId);
    }

    /** A business has one demo for each solution. */
    public function newestOfBusiness(int $businessId): ?Demo
    {
        return Demo::query()->where('business_id', $businessId)->orderByDesc('solution_id')->first();
    }

    /** Everything a person reads about one demo, newest first. */
    public function report(int $demoId): Demo
    {
        return Demo::query()->with([
            'versions' => fn (HasMany $versions) => $versions->orderByDesc('version'),
            'versions.tests' => fn (HasMany $tests) => $tests->orderByDesc('id'),
        ])->findOrFail($demoId);
    }

    /**
     * Demos without a version always come last.
     *
     * @param  Builder<Demo>  $query
     */
    public function sortByVersion(Builder $query, string $direction): void
    {
        $query->withExists('versions')->orderByDesc('versions_exists')->orderBy(
            DemoVersion::query()->select('version')->whereColumn('demo_id', 'demos.id')->orderByDesc('version')->limit(1),
            $direction,
        );
    }

    /**
     * By the last test of the newest version. Demos without a version always come last.
     *
     * @param  Builder<Demo>  $query
     * @param  'critical_count'|'warning_count'  $column
     */
    public function sortByTest(Builder $query, string $column, string $direction): void
    {
        $query->withExists('versions')->orderByDesc('versions_exists')->orderBy(
            DemoTest::query()->select($column)
                ->join('demo_versions', 'demo_versions.id', '=', 'demo_tests.demo_version_id')
                ->whereColumn('demo_versions.demo_id', 'demos.id')
                ->orderByDesc('demo_versions.version')
                ->orderByDesc('demo_tests.id')
                ->limit(1),
            $direction,
        );
    }

    public function create(DemoSpec $spec): Demo
    {
        return Demo::query()->createOrFirst(
            ['solution_id' => $spec->solutionId],
            ['business_id' => $spec->businessId, 'status' => DemoStatus::Running, 'round' => 1, 'spec' => get_object_vars($spec)],
        );
    }

    /** The newest version of the round that is being worked on. */
    public function latestOfRound(Demo $demo): ?DemoVersion
    {
        return $demo->versions()->where('round', $demo->round)->orderByDesc('version')->first();
    }

    /** @param  array<string, mixed>  $content */
    public function addVersion(Demo $demo, array $content, Design $design, int $repairAttempt): DemoVersion
    {
        return $demo->versions()->create([
            'version' => (int) $demo->versions()->max('version') + 1,
            'round' => $demo->round,
            'repair_attempt' => $repairAttempt,
            'content' => $content,
            'design' => $design->toArray(),
        ]);
    }

    public function latestPublishable(int $solutionId): ?DemoVersion
    {
        return DemoVersion::query()
            ->whereRelation('demo', 'solution_id', $solutionId)
            ->where('is_publishable', true)
            ->orderByDesc('version')
            ->first();
    }

    /** @return list<int> Ids of businesses with a demo that passed its test, in any version */
    public function businessesWithPublishableOne(): array
    {
        return Demo::query()->whereRelation('versions', 'is_publishable', true)->distinct()->pluck('business_id')->all();
    }
}
