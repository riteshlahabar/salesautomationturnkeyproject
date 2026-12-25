<?php

namespace Tests\Feature\Health;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Leads\Events\BusinessAdded;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Events\OpportunityQualified;
use Tests\Feature\Research\ResearchTestCase;

class RetryResearchTest extends ResearchTestCase
{
    use RetriesFailedJobs;

    public function test_a_retried_job_does_not_pay_again_for_finished_steps(): void
    {
        config(['queue.default' => 'database']);
        $this->ai
            ->willAnswer('extract', ['facts' => [$this->fact('products_services', 'It supplies milk.', 'We supply milk to 1,200 homes')]])
            ->willAnswer('research', ['conclusions' => [], 'opportunities' => [$this->opportunity(['U'])], 'conflicts' => []]);

        for ($try = 1; $try <= 4; $try++) {
            $this->ai->willAnswer('score', new AiUnavailable('Busy.'));
        }

        event(new BusinessAdded($this->business()->id));
        $this->workUntilItFails();
        $failed = (array) DB::table('failed_jobs')->sole();
        $this->assertSame(DossierStatus::Failed, $this->dossier()->status);

        $this->ai->willAnswer('score', $this->parts(90, ['U']));
        $this->retryAll();

        $this->assertSame(DossierStatus::Completed, $this->dossier()->status);
        $this->assertSame(['extract' => 1, 'research' => 1, 'score' => 5], array_count_values(array_column($this->ai->requests, 'task')));
        $this->assertSame([0, 0], [DB::table('jobs')->count(), DB::table('failed_jobs')->count()]);

        // The same failed job once more, now that all is done.
        DB::table('failed_jobs')->insert($failed);
        $this->retryAll();

        $this->assertCount(7, $this->ai->requests);
        $this->assertSame(0, DB::table('failed_jobs')->count());
        Event::assertDispatchedTimes(OpportunityQualified::class, 1);
    }
}
