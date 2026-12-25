<?php

namespace Tests\Feature\FullFlow;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Ai\Models\AiMonthlySpend;
use Modules\Ai\Models\AiUsage;
use Modules\Demo\Filament\Resources\Demos\Pages\ViewDemo;
use Modules\Demo\Models\Demo;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ViewProposal;
use Modules\Research\Filament\Resources\Dossiers\Pages\ViewResearch;
use Modules\Solution\Filament\Resources\Solutions\Pages\ViewSolution;
use Modules\Solution\Models\Solution;
use PHPUnit\Framework\Attributes\DataProvider;

/** After each failure the screen says why, a person goes on there, and nothing is paid or sent twice (PILOT-013, PILOT-016). */
class GoOnAfterFailureTest extends FullFlowTestCase
{
    private const string LIMIT = 'is reached. No call was made.';

    public function test_a_monthly_limit_reached_at_each_step_can_be_raised_and_the_work_goes_on(): void
    {
        $this->limitReachedAt('research');
        $this->upload([$this->dairy()]);
        $this->work();

        $research = $this->screenSays(ViewResearch::class, ['business' => $this->business()->id], self::LIMIT);
        $this->limitReachedAt('solution');
        $research->callAction('continue');
        $this->work();

        $solution = $this->screenSays(ViewSolution::class, ['solution' => Solution::query()->sole()->id], self::LIMIT);
        $this->limitReachedAt('demo');
        $solution->callAction('design_again');
        $this->work();

        $demo = $this->screenSays(ViewDemo::class, ['demo' => Demo::query()->sole()->id], self::LIMIT);
        $this->limitReachedAt('proposal');
        $demo->callAction('continue');
        $this->work();

        $proposal = $this->screenSays(ViewProposal::class, ['record' => $this->proposal()->id], self::LIMIT);
        config(['ai.monthly_limit_usd_cents' => 5000]);
        $proposal->callAction('new_version');
        $this->work();

        $this->assertSame(BusinessStatus::ProposalReady, $this->business()->status);
        $this->assertSame(['extract', 'research', 'score', 'solution', 'demo', 'proposal'], $this->claude->asked);
        $this->assertSame((int) AiUsage::query()->sum('cost_nano_usd'), AiMonthlySpend::query()->sole()->spent_nano_usd);
    }

    /** @return array<string, array{int, string}> */
    public static function portalFailures(): array
    {
        return [
            'wrong token' => [401, 'did not accept the token'],
            'field refused' => [422, 'The email must be valid.'],
            'too busy' => [429, 'got too many requests'],
            'broken' => [500, 'has a problem now (HTTP 500)'],
        ];
    }

    #[DataProvider('portalFailures')]
    public function test_a_proposal_that_the_portal_refused_is_sent_again_by_a_person(int $status, string $reason): void
    {
        $this->upload([$this->dairy()]);
        $this->work();
        $this->portal->willFail(...array_fill(0, 40, Http::response(['errors' => ['email' => ['The email must be valid.']]], $status)));
        $this->proposalScreen()->callAction('approve');
        $this->workUntilNothingIsLeft();

        $this->assertSame([], $this->portal->received);
        $this->assertSame(BusinessStatus::ProposalReady, $this->business()->status);
        $screen = $this->screenSays(ViewProposal::class, ['record' => $this->proposal()->id], $reason);

        $this->portal->isWellAgain();
        $screen->callAction('send_again');
        $this->workUntilNothingIsLeft();

        $this->assertCount(1, $this->portal->received);
        $this->assertSame(BusinessStatus::ProposalSent, $this->business()->status);
        $this->proposalScreen()->assertActionHidden('send_again')->assertActionHidden('approve');
        $this->assertCount(1, array_keys($this->claude->asked, 'proposal'));
    }

    public function test_an_answer_of_the_portal_that_got_lost_makes_no_second_proposal(): void
    {
        $this->upload([$this->dairy()]);
        $this->work();
        $this->portal->willFail(function (Request $request) {
            $this->portal->store($request->data());

            return Http::failedConnection();
        });
        $this->proposalScreen()->callAction('approve');
        $this->workUntilNothingIsLeft();

        $this->assertCount(1, $this->portal->proposals);
        $this->assertSame(BusinessStatus::ProposalSent, $this->business()->status);
    }

    /** The limit is there as soon as the task before this one is answered. */
    private function limitReachedAt(string $task): void
    {
        config(['ai.monthly_limit_usd_cents' => 5000]);
        $before = ['research' => 'extract', 'solution' => 'score', 'demo' => 'solution', 'proposal' => 'demo'][$task];
        $this->claude->afterwards($before, fn () => config(['ai.monthly_limit_usd_cents' => 1]));
    }

    /** @param  array<string, int>  $parameters */
    private function screenSays(string $page, array $parameters, string $reason): Testable
    {
        return Livewire::test($page, $parameters)->assertOk()->assertSee($reason);
    }

    private function proposalScreen(): Testable
    {
        return Livewire::test(ViewProposal::class, ['record' => $this->proposal()->id]);
    }

    /** Later tries wait some minutes; here they come at once. */
    private function workUntilNothingIsLeft(): void
    {
        for ($try = 0; $try < 6 && $this->queued() > 0; $try++) {
            DB::table('jobs')->update(['available_at' => now()->timestamp]);
            $this->work();
        }

        $this->assertSame(0, $this->queued());
    }
}
