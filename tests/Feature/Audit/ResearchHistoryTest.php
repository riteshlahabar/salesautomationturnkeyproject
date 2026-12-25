<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Carbon;
use Modules\Leads\Events\BusinessAdded;
use Modules\Research\Actions\StartResearch;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;
use Tests\Feature\Research\ResearchTestCase;

/** GOV-008 and GOV-009. */
class ResearchHistoryTest extends ResearchTestCase
{
    use ChecksHistory;

    public function test_every_version_keeps_its_evidence_its_score_and_the_ai_runs_that_made_it(): void
    {
        $this->answerAsClaude([...$this->answers('It supplies milk.', 90), ...$this->answers('It sells milk.', 40)]);
        $this->fakeWebsite(['https://asha.in/' => self::PAGE]);
        Carbon::setTestNow('2026-12-25 10:00:00');
        $business = $this->business();
        event(new BusinessAdded($business->id));
        $before = $this->allOf($this->version(1));

        Carbon::setTestNow('2026-12-27 10:00:00');
        $this->app->make(StartResearch::class)->handle($business->id, newVersion: true);

        $first = $this->version(1);
        $second = $this->version(2);
        $this->assertSame($before, $this->allOf($first));
        $this->assertSame(['It supplies milk.', 'It sells milk.'], [$this->aiFact($first)->statement, $this->aiFact($second)->statement]);
        $this->assertSame('We supply milk to 1,200 homes', $this->aiFact($first)->quote);
        $this->assertStringContainsString('1,200 homes', $this->aiFact($first)->source->content);
        $this->assertSame(['25/12/2026', '27/12/2026'], [$first->sources->sole()->fetched_at->format('d/m/Y'), $second->sources->sole()->fetched_at->format('d/m/Y')]);

        // The score change: both scores with their parts, reasons and time.
        $this->assertGreaterThan($second->score->total, $first->score->total);
        $this->assertSame([90, 40], [$first->score->dimensions[0]['points'], $second->score->dimensions[0]['points']]);
        $this->assertTrue($first->score->created_at->lt($second->score->created_at));

        foreach ([$first, $second] as $version) {
            $this->assertMadeByAi($version, [
                'Facts' => ['extract', 'extract-v1'],
                'Analysis' => ['research', 'analysis-v1'],
                'Score' => ['score', 'score-v1'],
            ]);
        }
    }

    public function test_finished_research_cannot_be_changed_or_deleted(): void
    {
        $this->answerEverything();
        event(new BusinessAdded($this->business()->id));
        $dossier = $this->dossier();

        $this->assertCannotBeChanged($dossier, ['limitations' => '[]']);
        $this->assertCannotBeChanged($dossier->sources()->first(), ['content' => 'x']);
        $this->assertCannotBeChanged($dossier->claims()->first(), ['statement' => 'x']);
        $this->assertCannotBeChanged($dossier->opportunities()->first(), ['title' => 'x']);
        $this->assertCannotBeChanged($dossier->score, ['total' => 1]);
    }

    /** @return list<array<string, mixed>> */
    private function answers(string $statement, int $points): array
    {
        return [
            ['facts' => [$this->fact('products_services', $statement, 'We supply milk to 1,200 homes')]],
            ['conclusions' => [], 'opportunities' => [$this->opportunity(['U'])], 'conflicts' => []],
            $this->parts($points, ['U']),
        ];
    }

    private function version(int $number): ResearchDossier
    {
        return ResearchDossier::query()->where('version', $number)->sole();
    }

    private function aiFact(ResearchDossier $dossier): ResearchClaim
    {
        return $dossier->claims()->where('kind', ClaimKind::VerifiedFact)->whereNotNull('quote')->sole();
    }

    /** @return array<string, mixed> */
    private function allOf(ResearchDossier $dossier): array
    {
        return $dossier->load(['sources', 'claims', 'opportunities', 'score'])->toArray();
    }
}
