<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Facades\Queue;
use LogicException;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Services\AuditRecorder;
use Modules\IntentScore\Jobs\SendProposal;
use Modules\Proposal\Actions\ApproveProposal;
use Modules\Proposal\Actions\EditProposal;
use Modules\Proposal\Actions\SendBackProposal;
use Modules\Proposal\Actions\WriteTexts;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Jobs\WriteProposal;
use Modules\Proposal\Models\ProposalVersion;
use RuntimeException;
use Tests\Feature\Proposal\ProposalTestCase;

/** GOV-013. */
class ProposalHistoryTest extends ProposalTestCase
{
    use ChecksHistory;

    public function test_every_version_stays_with_its_decision_and_the_ai_run_that_made_it(): void
    {
        $first = $this->writtenByClaude();
        $user = $this->signInWith();
        app(SendBackProposal::class)->handle($user, $first->id, 'Too long');
        $before = $first->fresh()->toArray();

        $second = app(EditProposal::class)->handle($first->id, $this->texts(['solution' => 'Shorter.']));
        Queue::fake([SendProposal::class]);
        app(ApproveProposal::class)->handle($user, $second->id);

        $this->assertSame($before, $first->fresh()->toArray());
        $this->assertSame([VersionStatus::SentBack, $user->id, 'Too long'], [$first->fresh()->status, $first->fresh()->decided_by, $first->fresh()->sent_back_reason]);
        $this->assertSame([2, VersionStatus::Approved, $user->id], [$second->fresh()->version, $second->fresh()->status, $second->fresh()->decided_by]);
        $this->assertNotNull($second->fresh()->decided_at);

        // The AI made the first version and the person the second one.
        $this->assertMadeByAi($first, ['Proposal' => ['proposal', 'proposal-v1']]);
        $this->assertMadeByAi($second, []);
        $edit = AuditLog::query()->where(['record_type' => 'Proposal', 'action' => 'updated'])->sole();
        $this->assertSame([$user->id, 1, 2, 'Shorter.'], [$edit->user_id, $edit->old_values['version'], $edit->new_values['version'], $edit->new_values['solution']]);
    }

    public function test_the_texts_are_not_saved_without_their_ai_run(): void
    {
        $version = $this->unwritten();
        $this->ai->willAnswer('proposal', $this->texts());
        $this->mock(AuditRecorder::class)->shouldReceive('madeByAi')->andThrow(new RuntimeException('Log error'));

        $this->assertThrows(fn () => app(WriteTexts::class)->handle($version->id), RuntimeException::class, 'Log error');

        $this->assertSame([VersionStatus::Writing, null], [$version->fresh()->status, $version->fresh()->content]);
    }

    public function test_what_a_version_is_made_from_is_fixed_before_it_is_written(): void
    {
        $version = $this->unwritten();

        foreach ($this->madeFrom() as $change) {
            $this->assertCannotBeChanged($version, $change);
        }
    }

    public function test_a_written_version_and_its_proposal_cannot_be_changed_or_deleted(): void
    {
        $version = $this->written();

        foreach ([...$this->madeFrom(), ['content' => '[]'], ['fields' => '[]']] as $change) {
            $this->assertCannotBeChanged($version, $change);
        }

        $this->assertCannotBeChanged($version->proposal, ['business_id' => 999]);
        $this->assertThrows(fn () => $version->proposal->versions()->delete(), LogicException::class);
    }

    public function test_a_decision_is_made_once(): void
    {
        $user = $this->signInWith();
        Queue::fake([SendProposal::class]);
        $sentBack = $this->written();
        app(SendBackProposal::class)->handle($user, $sentBack->id, 'Too long');
        $approved = app(EditProposal::class)->handle($sentBack->id, $this->texts(['solution' => 'Shorter.']));
        app(ApproveProposal::class)->handle($user, $approved->id);

        foreach ([$sentBack, $approved] as $version) {
            foreach ([['status' => 'waiting'], ['decided_by' => 999], ['decided_at' => null], ['sent_back_reason' => 'x']] as $change) {
                $this->assertCannotBeChanged($version, $change);
            }
        }
    }

    private function writtenByClaude(): ProposalVersion
    {
        $version = $this->unwritten();
        $this->answerAsClaude([$this->texts()]);
        app(WriteTexts::class)->handle($version->id);

        return $version->fresh();
    }

    /** The job is held back, so there is a version without texts. */
    private function unwritten(): ProposalVersion
    {
        Queue::fake([WriteProposal::class]);
        $this->makeDemo($this->solutionWithExtra());

        return $this->newest();
    }

    /** @return list<array<string, mixed>> */
    private function madeFrom(): array
    {
        return [
            ['version' => 9], ['solution_id' => 999], ['demo_version_id' => 999], ['offer' => '[]'], ['details' => '[]'],
            ['essentials_price_paise' => 100], ['plus_price_paise' => 100],
        ];
    }
}
