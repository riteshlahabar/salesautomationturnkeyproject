<?php

namespace Tests\Feature\Audit;

use Modules\Access\Models\User;
use Modules\Audit\Models\AuditLog;
use Modules\Demo\Actions\RequestDemo;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Services\DemoFiles;
use Tests\Feature\Demo\DemoContent;
use Tests\Feature\Demo\DemoTestCase;

/** GOV-012. */
class DemoHistoryTest extends DemoTestCase
{
    use ChecksHistory;

    public function test_every_version_keeps_its_content_file_test_and_the_ai_run_that_made_it(): void
    {
        $broken = DemoContent::answer();
        $broken['screens'][1]['intro'] = 'Only ₹500.';
        $repair = [...DemoContent::repair(), 'screens' => [DemoContent::answer()['screens'][1]]];
        $this->answerAsClaude([$broken, $repair, DemoContent::answer()]);
        $this->solutionIsReady();
        $before = $this->versions();
        $user = User::factory()->superAdministrator()->create();
        $this->actingAs($user);

        $this->app->make(RequestDemo::class)->handle($this->demo()->id, newRound: true);

        $versions = $this->versions();
        $this->assertSame($before, array_slice($versions, 0, 2));
        $this->assertSame([[1, 1, 0], [2, 1, 1], [3, 2, 0]], array_map(fn (array $version): array => [$version['version'], $version['round'], $version['repair_attempt']], $versions));
        $this->assertSame([1, 1, 1], array_map(fn (array $version): int => count($version['tests']), $versions));

        [$first, $second, $third] = DemoVersion::query()->orderBy('version')->get()->all();
        $this->assertStringContainsString('Only ₹500.', $this->app->make(DemoFiles::class)->read($first));
        $this->assertMadeByAi($first, ['Demo' => ['demo', 'demo-v2']]);
        $this->assertMadeByAi($second, ['Demo repair' => ['demo_repair', 'demo-repair-v2']]);
        $this->assertMadeByAi($third, ['Demo' => ['demo', 'demo-v2']]);
        $entry = AuditLog::query()->where('action', 'demo_started')->sole();
        $this->assertSame([$user->id, 2], [$entry->user_id, $entry->new_values['round']]);
    }

    public function test_a_version_and_its_test_cannot_be_changed_or_deleted(): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();
        $version = DemoVersion::query()->sole();

        $this->assertCannotBeChanged($version, ['content' => '[]']);
        $this->assertCannotBeChanged($version, ['file_hash' => 'x']);
        $this->assertCannotBeChanged($version, ['is_publishable' => false]);
        $this->assertCannotBeChanged($version->tests()->sole(), ['critical_count' => 9]);
        $this->assertCannotBeChanged($this->demo(), ['solution_id' => 8]);
    }

    /** @return list<array<string, mixed>> */
    private function versions(): array
    {
        return DemoVersion::query()->with('tests')->orderBy('version')->get()->toArray();
    }
}
