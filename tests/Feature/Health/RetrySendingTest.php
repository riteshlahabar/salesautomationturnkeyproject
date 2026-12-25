<?php

namespace Tests\Feature\Health;

use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\IntentScore\Contracts\ProposalSource;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Jobs\SendProposal;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Models\SentVersion;
use Tests\Feature\IntentScore\IntentScoreTestCase;

class RetrySendingTest extends IntentScoreTestCase
{
    use RetriesFailedJobs;

    private bool $isPortalAway = true;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Http::fake(fn () => $this->isPortalAway ? Http::response('', 503) : Http::response($this->publishedAnswer()));
        $this->app->instance(ProposalSource::class, new class($this->proposal(...)) implements ProposalSource
        {
            public function __construct(private readonly Closure $make) {}

            public function toPublish(int $proposalId, int $version): ProposalToPublish
            {
                return ($this->make)($version);
            }
        });
    }

    /** The portal keeps one proposal for each external id, so the same id every time means no second proposal. */
    public function test_a_retried_job_gives_one_proposal_with_one_link(): void
    {
        SendProposal::dispatch(7, 1);
        $this->workUntilItFails();

        $this->isPortalAway = false;
        $this->retryAll();

        $this->assertSame([1, 1, 0], [SentProposal::count(), SentVersion::count(), DB::table('failed_jobs')->count()]);
        $this->assertSame('https://portal.test/35/bark-bath', SentProposal::sole()->url);
        Http::assertNotSent(fn (Request $request): bool => $request['external_id'] !== 'proposal-7');
    }

    public function test_an_old_failed_job_does_not_replace_a_newer_version(): void
    {
        SendProposal::dispatch(7, 1);
        $this->workUntilItFails();
        $this->isPortalAway = false;
        $this->publish(2);
        $sent = count(Http::recorded());

        $this->retryAll();

        Http::assertSentCount($sent);
        $this->assertSame([2], SentVersion::pluck('version')->all());
    }
}
