<?php

namespace Tests\Feature\Research;

use Illuminate\Support\Facades\Event;
use LogicException;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Events\BusinessAdded;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\ScoreCategory;
use Modules\Research\Events\OpportunityQualified;
use Modules\Research\Models\OpportunityScore;
use Modules\Research\Services\ScoreSettings;
use PHPUnit\Framework\Attributes\DataProvider;

class ScoreTest extends ResearchTestCase
{
    public function test_code_works_out_the_total_and_limits_parts_without_evidence(): void
    {
        $score = $this->score($this->parts(80, ['U'], [
            'buying_signals' => ['reason' => 'A guess.', 'basis' => [], 'points' => 100],
            'competitive_gap' => ['reason' => 'No competitor is known.', 'basis' => ['U'], 'points' => 100],
            'project_value' => ['reason' => 'Out of range.', 'basis' => ['U'], 'points' => 5000],
            'decision_maker' => ['reason' => 'Out of range.', 'basis' => ['U'], 'points' => -20],
        ]));

        $parts = array_column($score->dimensions, null, 'name');
        $this->assertSame([80, 80, 30, 100, 30, 0], array_column(array_diff_key($parts, ['evidence_confidence' => 0]), 'points'));
        // 4 signals and 1 quoted fact are all verified.
        $this->assertSame(100, $parts['evidence_confidence']['points']);
        $this->assertSame(intdiv(80 * 20 + 80 * 20 + 30 * 15 + 100 * 15 + 30 * 10 + 0 + 100 * 10 + 50, 100), $score->total);
        $this->assertSame([ScoreCategory::Strong, Confidence::High], [$score->category, $score->confidence]);
        $this->assertStringContainsString('Without evidence, so limited: buying signals, competitive gap', $score->explanation);
        $this->assertSame('Because.', $parts['technology_gap']['reason']);
    }

    #[DataProvider('thresholds')]
    public function test_only_a_score_at_the_threshold_is_announced(int $threshold, bool $isQualified): void
    {
        config(['research.score.qualify' => $threshold]);

        // Six parts of 60, of which competitive gap is held at 30, and evidence confidence of 100: 61.
        $score = $this->score($this->parts(60, ['U']));

        $this->assertSame([61, $isQualified], [$score->total, $score->is_qualified]);
        Event::assertDispatchedTimes(OpportunityQualified::class, $isQualified ? 1 : 0);
        $this->assertSame($isQualified ? BusinessStatus::Qualified : BusinessStatus::NotQualified, Business::query()->sole()->status);

        if ($isQualified) {
            Event::assertDispatched(OpportunityQualified::class, fn (OpportunityQualified $event): bool => $event->businessId === $this->dossier()->business_id);
        }
    }

    /** @return array<string, array{int, bool}> */
    public static function thresholds(): array
    {
        return ['reached' => [61, true], 'one short' => [62, false]];
    }

    public function test_too_little_evidence_asks_for_research_and_never_qualifies(): void
    {
        config(['research.score.qualify' => 1]);

        $score = $this->score($this->parts(100, []));

        $this->assertSame([ScoreCategory::ResearchRequired, false], [$score->category, $score->is_qualified]);
        Event::assertNotDispatched(OpportunityQualified::class);
    }

    /** @param  array<string, mixed>  $settings */
    #[DataProvider('wrongSettings')]
    public function test_wrong_settings_are_refused(array $settings): void
    {
        config($settings);

        $this->expectException(LogicException::class);
        $this->app->make(ScoreSettings::class)->check();
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function wrongSettings(): array
    {
        return [
            'total is 101' => [['research.score.weights.technology_gap' => 21]],
            'not whole' => [['research.score.weights.technology_gap' => 20.0]],
            'unknown part' => [['research.score.weights.other' => 0]],
            'empty threshold' => [['research.score.qualify' => '']],
            'threshold too high' => [['research.score.qualify' => '101']],
        ];
    }

    /** @param  array<string, array<string, mixed>>  $parts */
    private function score(array $parts): OpportunityScore
    {
        $this->ai
            ->willAnswer('extract', ['facts' => [$this->fact('products_services', 'It supplies milk.', 'We supply milk to 1,200 homes')]])
            ->willAnswer('research', ['conclusions' => [], 'opportunities' => [], 'conflicts' => []])
            ->willAnswer('score', $parts);

        event(new BusinessAdded($this->business()->id));

        return OpportunityScore::sole();
    }
}
