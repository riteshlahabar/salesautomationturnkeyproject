<?php

namespace Tests\Feature\Leads;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Modules\Leads\Models\Business;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Two real processes upload the same businesses at the same moment.
 */
class SimultaneousImportTest extends TestCase
{
    use DatabaseTruncation;

    private const int ROWS = 1000;

    protected function tearDown(): void
    {
        foreach (['lead_import_rows', 'lead_import_batches', 'businesses', 'cache_locks'] as $table) {
            DB::table($table)->delete();
        }

        parent::tearDown();
    }

    /**
     * The "array" store shares no lock, so there only the unique indexes stop duplicates.
     */
    #[DataProvider('stores')]
    public function test_two_uploads_together_add_each_business_once(string $cacheStore): void
    {
        $startAt = microtime(true) + 4;
        $workers = array_map(fn (string $direction): Process => $this->worker($cacheStore, $startAt, $direction), ['up', 'down']);

        foreach ($workers as $worker) {
            $worker->start();
        }

        $totals = [0, 0, 0, 0];

        foreach ($workers as $worker) {
            $this->assertSame(0, $worker->wait(), $worker->getOutput().$worker->getErrorOutput());

            foreach (json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR) as $position => $count) {
                $totals[$position] += $count;
            }
        }

        $this->assertSame([self::ROWS, self::ROWS, 0, 0], $totals);
        $this->assertSame(self::ROWS, Business::query()->count());
        $this->assertSame(self::ROWS, DB::table('lead_import_rows')->whereNotNull('matched_business_id')->count());
    }

    public static function stores(): array
    {
        return ['shared lock' => ['database'], 'unique indexes only' => ['array']];
    }

    private function worker(string $cacheStore, float $startAt, string $direction): Process
    {
        $database = DB::connection()->getConfig();

        return new Process(
            [PHP_BINARY, __DIR__.'/import_worker.php', (string) $startAt, '9000000000', (string) self::ROWS, $direction],
            base_path(),
            [
                'APP_ENV' => 'testing',
                'CACHE_STORE' => $cacheStore,
                'DB_CONNECTION' => $database['name'],
                'DB_HOST' => $database['host'],
                'DB_PORT' => (string) $database['port'],
                'DB_DATABASE' => $database['database'],
                'DB_USERNAME' => $database['username'],
                'DB_PASSWORD' => (string) $database['password'],
            ],
            timeout: 100,
        );
    }
}
