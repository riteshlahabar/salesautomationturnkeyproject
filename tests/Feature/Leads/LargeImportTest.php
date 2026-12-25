<?php

namespace Tests\Feature\Leads;

use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Leads\Actions\ImportBusinesses;
use Tests\TestCase;

class LargeImportTest extends TestCase
{
    use BuildsSheets, RefreshDatabase;

    private const int ROWS = 5000;

    /**
     * Every fifth row repeats the mobile of an earlier one, usually from another part of the file.
     */
    public function test_five_thousand_rows_need_few_queries_and_little_memory(): void
    {
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        memory_reset_peak_usage();
        $before = memory_get_usage();
        $started = microtime(true);

        $batch = app(ImportBusinesses::class)->handle($this->rows(), 'large.xlsx');

        $seconds = microtime(true) - $started;
        $megabytes = (memory_get_peak_usage() - $before) / 1024 / 1024;

        $this->assertSame([4000, 1000, 0, 0], $this->counts($batch));
        $this->assertDatabaseCount('businesses', 4000);
        $this->assertLessThan(120, $queries);
        $this->assertLessThan(40, $megabytes, "{$megabytes} MB");
        $this->assertLessThan(60, $seconds, "{$seconds} s");
    }

    private function rows(): Generator
    {
        yield self::HEADINGS;

        foreach (range(1, self::ROWS) as $number) {
            $mobile = $number % 5 === 0 ? (int) ($number / 5) * 5 - 4 : $number;

            yield [
                'Shri '.substr(md5((string) $number), 0, 20).' Traders', (string) (9000000000 + $mobile), 'Pune',
                "info{$mobile}@example{$mobile}.in", "https://www.example{$mobile}.in",
            ];
        }
    }
}
