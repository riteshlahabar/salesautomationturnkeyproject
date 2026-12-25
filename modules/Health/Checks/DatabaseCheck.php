<?php

namespace Modules\Health\Checks;

use Illuminate\Support\Facades\DB;
use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;

class DatabaseCheck implements HealthCheck
{
    public function name(): string
    {
        return 'database';
    }

    public function run(): HealthResult
    {
        DB::table('migrations')->exists();

        return new HealthResult(true, 'answers');
    }
}
