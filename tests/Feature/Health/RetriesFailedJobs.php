<?php

namespace Tests\Feature\Health;

use Illuminate\Support\Facades\DB;

trait RetriesFailedJobs
{
    /** Works like the worker on the server until the job has used all its tries. */
    private function workUntilItFails(): void
    {
        foreach ([0, 61, 301, 901] as $seconds) {
            $this->travel($seconds)->seconds();
            $this->work();
        }

        $this->assertSame([0, 1], [DB::table('jobs')->count(), DB::table('failed_jobs')->count()]);
    }

    /** The command a person uses on the server. */
    private function retryAll(): void
    {
        $this->artisan('queue:retry', ['id' => ['all']])->assertSuccessful();
        $this->work();
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0]);
    }
}
