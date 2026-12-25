<?php

namespace Modules\Health\Checks;

use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;
use RuntimeException;

class DiskCheck implements HealthCheck
{
    public function name(): string
    {
        return 'disk';
    }

    public function run(): HealthResult
    {
        $bytes = disk_free_space(storage_path()) ?: throw new RuntimeException('The free disk space is not known.');
        $megabytes = (int) ($bytes / 1024 / 1024);

        return new HealthResult($megabytes >= config('health.smallest_free_disk_megabytes'), "{$megabytes} MB free");
    }
}
