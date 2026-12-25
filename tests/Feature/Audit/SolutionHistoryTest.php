<?php

namespace Tests\Feature\Audit;

use Modules\Access\Models\User;
use Modules\Audit\Models\AuditLog;
use Modules\Solution\Actions\ChooseMinimumPrice;
use Modules\Solution\Actions\OverridePrice;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;
use Tests\Feature\Solution\SolutionTestCase;

/** GOV-010, GOV-011 and GOV-015. */
class SolutionHistoryTest extends SolutionTestCase
{
    use ChecksHistory;

    public function test_every_version_keeps_its_design_and_the_ai_run_that_made_it(): void
    {
        $this->minimumPrice();
        $this->answerAsClaude([$this->answer(['title' => 'First design'])]);
        $this->qualify();
        $first = $this->solution();
        $before = $this->allOf($first);

        $this->dossier = $this->newDossier(version: 2);
        $this->answerAsClaude([$this->answer(['title' => 'Second design'])]);
        $this->qualify();

        $this->assertSame($before, $this->allOf($first->fresh()));
        $this->assertSame([[1, 'First design'], [2, 'Second design']], Solution::query()->orderBy('version')->get()->map(fn (Solution $solution): array => [$solution->version, $solution->title])->all());
        $this->assertMadeByAi($first, ['Solution' => ['solution', 'solution-v1']]);
        $this->assertMadeByAi($this->solution(), ['Solution' => ['solution', 'solution-v1']]);
        $this->assertCannotBeChanged($first, ['title' => 'x']);
        $this->assertCannotBeChanged($first->modules()->first(), ['name' => 'x']);
    }

    public function test_a_price_keeps_everything_it_was_worked_out_from(): void
    {
        $minimum = $this->minimumPrice();
        $solution = $this->solve();
        $administrator = User::factory()->superAdministrator()->create();
        $this->actingAs($administrator);

        $this->app->make(OverridePrice::class)->handle($administrator, $solution->id, 250_000_00, 'Extra training');

        [$first, $second] = $solution->calculations()->get()->all();
        $this->assertSame([$solution->id, null, null, $minimum->id, 200_000_00], [$first->solution_id, $first->user_id, $first->old_price_paise, $first->minimum_price_id, $first->minimum_price_paise]);
        $this->assertSame([$solution->id, $administrator->id, $first->price_paise, 250_000_00, 'Extra training'], [$second->solution_id, $second->user_id, $second->old_price_paise, $second->price_paise, $second->reason]);
        foreach ([$first, $second] as $calculation) {
            $this->assertNotNull($calculation->created_at);
            $this->assertNotEmpty($calculation->cost_parts);
            $this->assertEqualsCanonicalizing(array_column(PricingKey::cases(), 'value'), array_keys($calculation->settings));
        }
        $this->assertCannotBeChanged($first, ['price_paise' => 1]);
    }

    public function test_another_choice_of_a_minimum_price_keeps_the_old_one_and_the_person(): void
    {
        // Without a main module there is no price, so the solution keeps waiting after the first choice.
        $solution = $this->solve(['modules' => [$this->module(['needs' => []])]]);
        $administrator = User::factory()->superAdministrator()->create();
        $this->actingAs($administrator);

        foreach (['Dairy system', 'Farm system'] as $name) {
            $solution = $this->app->make(ChooseMinimumPrice::class)->handle($administrator, $solution->id, $this->minimumPrice($name));
        }

        $this->assertSame(SolutionStatus::NeedsPerson, $solution->status);
        $entries = AuditLog::query()->where(['action' => 'updated', 'record_type' => 'Solution', 'record_id' => $solution->id])->orderBy('id')->get();
        $this->assertSame([$administrator->id, $administrator->id], $entries->pluck('user_id')->all());
        $this->assertSame([null, ['minimum_price' => 'Dairy system']], $entries->pluck('old_values')->all());
        $this->assertSame([['minimum_price' => 'Dairy system'], ['minimum_price' => 'Farm system']], $entries->pluck('new_values')->all());
    }

    /** @return array<string, mixed> */
    private function allOf(Solution $solution): array
    {
        return $solution->load(['modules', 'calculations'])->toArray();
    }
}
