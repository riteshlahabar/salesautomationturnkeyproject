<?php

namespace Tests\Feature\Health;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Health\Checks\DatabaseCheck;
use Modules\Health\Services\WorkerPulse;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    private string $backups;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backups = storage_path('framework/testing/backups-'.Str::random(8));
        File::ensureDirectoryExists($this->backups);
        config(['queue.default' => 'database', 'health.backup_dir' => $this->backups, 'health.smallest_free_disk_megabytes' => 1]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backups);

        parent::tearDown();
    }

    public function test_it_is_ok_when_everything_runs(): void
    {
        $this->backup();
        $this->runWorker();

        $this->artisan('health:check')->assertSuccessful()
            ->expectsOutputToContain('ok      database: answers')
            ->expectsOutputToContain('ok      queue: no job is waiting');
    }

    public function test_a_worker_that_stopped_is_seen_after_a_minute(): void
    {
        $this->artisan('health:check --only=worker')->assertFailed();

        $this->runWorker();
        $this->travel(50)->seconds();
        $this->artisan('health:check --only=worker')->assertSuccessful();

        $this->travel(20)->seconds();
        $this->artisan('health:check --only=worker')->assertFailed()->expectsOutputToContain('NOT OK  worker: gives no sign');
    }

    public function test_a_worker_that_stops_in_the_normal_way_is_seen_at_once(): void
    {
        $this->runWorker();
        $this->artisan('health:check --only=worker')->assertSuccessful();

        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        $this->artisan('health:check --only=worker')->assertFailed();
    }

    public function test_a_worker_counts_as_alive_for_as_long_as_its_job_may_take(): void
    {
        dispatch(new LongJob);

        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0]);

        $this->travel(1800)->seconds();
        $this->assertTrue(app(WorkerPulse::class)->isAlive());
        $this->travel(61)->seconds();
        $this->assertFalse(app(WorkerPulse::class)->isAlive());
    }

    public function test_a_job_that_runs_in_the_web_request_is_no_sign_of_a_worker(): void
    {
        LongJob::dispatchSync();

        $this->assertFalse(app(WorkerPulse::class)->isAlive());
    }

    public function test_a_job_that_waits_too_long_is_not_ok_but_a_later_try_does_not_count(): void
    {
        dispatch(new LongJob);
        dispatch((new LongJob)->delay(now()->addDay()));

        $this->travel(359)->minutes();
        $this->artisan('health:check --only=queue')->assertSuccessful()->expectsOutputToContain('oldest job waits 359 minutes');

        $this->travel(2)->minutes();
        $this->artisan('health:check --only=queue')->assertFailed();

        DB::table('jobs')->whereNull('reserved_at')->orderBy('id')->limit(1)->update(['reserved_at' => now()->getTimestamp()]);
        $this->artisan('health:check --only=queue')->assertSuccessful();
    }

    public function test_only_new_failed_jobs_are_not_ok(): void
    {
        DB::table('failed_jobs')->insert(['uuid' => 'a', 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'Secret Person', 'failed_at' => now()]);

        $this->artisan('health:check --only=failed')->assertFailed()
            ->expectsOutputToContain('1 failed jobs in 24 hours, 1 in all')
            ->doesntExpectOutputToContain('Secret Person');

        $this->travel(25)->hours();
        $this->artisan('health:check --only=failed')->assertSuccessful();
    }

    public function test_a_missing_or_old_backup_is_not_ok(): void
    {
        $this->artisan('health:check --only=backup')->assertFailed()->expectsOutputToContain('no backup found');

        $this->backup(hoursAgo: 40);
        $this->artisan('health:check --only=backup')->assertFailed()->expectsOutputToContain('last one 40 hours ago');

        $this->backup(hoursAgo: 20);
        $this->artisan('health:check --only=backup')->assertSuccessful();

        config(['health.backup_dir' => null]);
        $this->artisan('health:check --only=backup')->assertFailed();
    }

    public function test_a_full_disk_is_not_ok(): void
    {
        config(['health.smallest_free_disk_megabytes' => PHP_INT_MAX]);

        $this->artisan('health:check --only=disk')->assertFailed();
    }

    public function test_an_error_shows_and_logs_no_details(): void
    {
        $this->mock(DatabaseCheck::class, function ($check): void {
            $check->shouldReceive('name')->andReturn('database');
            $check->shouldReceive('run')->andThrow(new \RuntimeException('password for user owner'));
        });
        Log::spy();

        $this->artisan('health:check --only=database')->assertFailed()
            ->expectsOutputToContain('NOT OK  database: cannot be checked')
            ->doesntExpectOutputToContain('owner');

        Log::shouldHaveReceived('error')->once()->with('Health: not ok.', ['database' => 'cannot be checked']);
    }

    public function test_an_unknown_name_is_an_error_and_not_ok(): void
    {
        $this->artisan('health:check --only=databse')->assertExitCode(2);
    }

    public function test_the_public_page_says_nothing_about_the_checks(): void
    {
        $this->get('/up')->assertOk()->assertDontSee(['worker', 'backup', 'queue']);
    }

    /** The sign of a worker that looks for work, as on the server every few seconds. */
    private function runWorker(): void
    {
        event(new Looping('database', 'uploads,default'));
    }

    private function backup(int $hoursAgo = 0): void
    {
        $file = $this->backups.'/'.config('database.connections.pgsql.database').'-20261225-0000'.str_pad((string) $hoursAgo, 2, '0', STR_PAD_LEFT).'.dump';
        touch($file, now()->subHours($hoursAgo)->getTimestamp());
    }
}
