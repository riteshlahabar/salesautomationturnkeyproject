<?php

namespace Modules\Health\Checks;

use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;

/** Looks for the files deploy/backup.sh makes: <database>-<date>-<time>.dump. */
class BackupCheck implements HealthCheck
{
    public function name(): string
    {
        return 'backup';
    }

    public function run(): HealthResult
    {
        $folder = config('health.backup_dir');

        if (blank($folder)) {
            return new HealthResult(false, 'BACKUP_DIR is not set in .env');
        }

        $files = glob($folder.'/'.config('database.connections.pgsql.database').'-*.dump') ?: [];

        if ($files === []) {
            return new HealthResult(false, 'no backup found');
        }

        $hours = intdiv(now()->getTimestamp() - max(array_map(filemtime(...), $files)), 3600);

        return new HealthResult($hours < config('health.oldest_backup_hours'), "last one {$hours} hours ago");
    }
}
