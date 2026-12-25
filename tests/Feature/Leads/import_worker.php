<?php

/*
 * One upload in its own process, for SimultaneousImportTest.
 * Arguments: time to start at, first mobile number, rows, direction.
 */

use Illuminate\Contracts\Console\Kernel;
use Modules\Leads\Actions\ImportBusinesses;
use Modules\Leads\Events\BusinessAdded;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
// Research would open the website of each new business.
$app->make('events')->forget(BusinessAdded::class);

[, $startAt, $firstMobile, $count, $direction] = $argv;

$rows = array_map(
    fn (int $number): array => ["Business {$number}", (string) ($firstMobile + $number), "City {$number}"],
    range(0, $count - 1),
);

if ($direction === 'down') {
    $rows = array_reverse($rows);
}

$import = $app->make(ImportBusinesses::class);
usleep((int) max(0, ($startAt - microtime(true)) * 1_000_000));

$batch = $import->handle([['Business name', 'Mobile', 'City'], ...$rows], 'worker.csv');

echo json_encode([$batch->added_count, $batch->duplicate_count, $batch->review_count, $batch->invalid_count]);
