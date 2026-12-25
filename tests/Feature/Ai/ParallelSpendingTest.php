<?php

namespace Tests\Feature\Ai;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Modules\Ai\Repositories\MonthlySpendRepository;
use Tests\TestCase;

/** Uses two real connections, because the danger is two jobs reading the same amount at the same time. */
class ParallelSpendingTest extends TestCase
{
    use DatabaseMigrations;

    public function test_a_second_job_waits_and_then_sees_the_money_of_the_first(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Needs PostgreSQL.');
        }

        config(['database.connections.second' => config('database.connections.pgsql')]);
        $months = app(MonthlySpendRepository::class);
        $this->assertTrue($months->addWithinLimit('2026-12', 10, 100));

        $second = DB::connection('second');
        $second->beginTransaction();
        $second->table('ai_monthly_spends')->where('month', '2026-12')->increment('spent_nano_usd', 60);

        DB::statement("set lock_timeout = '300ms'");

        try {
            $months->addWithinLimit('2026-12', 40, 100);
            $this->fail('The first job did not wait for the second one.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', $exception->getCode());
        }

        $second->commit();

        $this->assertFalse($months->addWithinLimit('2026-12', 40, 100));
        $this->assertTrue($months->addWithinLimit('2026-12', 30, 100));
        $second->disconnect();
    }
}
