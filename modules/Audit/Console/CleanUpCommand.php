<?php

namespace Modules\Audit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Audit\Actions\CleanUpTechnicalRecords;
use Modules\Audit\Exceptions\WrongRetentionPeriod;

class CleanUpCommand extends Command
{
    protected $signature = 'audit:clean-up {--dry-run : Only show how many records would be deleted}';

    protected $description = 'Delete technical records that are older than their period in .env';

    public function handle(CleanUpTechnicalRecords $cleanUp): int
    {
        try {
            $counts = $cleanUp->handle((bool) $this->option('dry-run'));
        } catch (WrongRetentionPeriod $exception) {
            Log::error('Clean up: '.$exception->getMessage());
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($counts === []) {
            $this->info('No retention period is set in .env, so everything is kept.');
        }

        foreach ($counts as $name => $count) {
            $this->info(str_replace('_', ' ', $name).': '.$count.($this->option('dry-run') ? ' would be deleted' : ' deleted'));
        }

        return self::SUCCESS;
    }
}
