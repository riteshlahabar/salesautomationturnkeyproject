<?php

namespace Modules\Leads\Console;

use Illuminate\Console\Command;
use Modules\Leads\Actions\RefreshBusinessStatuses;

class RefreshStatusCommand extends Command
{
    protected $signature = 'leads:refresh-status';

    protected $description = 'Give existing businesses the status of the furthest step they reached; safe to repeat';

    public function handle(RefreshBusinessStatuses $refresh): int
    {
        $this->info("Businesses with a new status: {$refresh->handle()}.");

        return self::SUCCESS;
    }
}
