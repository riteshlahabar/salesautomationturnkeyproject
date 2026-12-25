<?php

namespace Modules\Demo\Repositories;

use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;

class DemoRepository
{
    public function forSolution(int $solutionId): ?Demo
    {
        return Demo::query()->where('solution_id', $solutionId)->first();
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
    public function addVersion(Demo $demo, array $content, int $repairAttempt): DemoVersion
    {
        return $demo->versions()->create([
            'version' => (int) $demo->versions()->max('version') + 1,
            'round' => $demo->round,
            'repair_attempt' => $repairAttempt,
            'content' => $content,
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
}
