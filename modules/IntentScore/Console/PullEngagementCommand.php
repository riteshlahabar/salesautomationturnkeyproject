<?php

namespace Modules\IntentScore\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\IntentScore\Actions\PullEngagement;
use Modules\IntentScore\Exceptions\PortalException;

class PullEngagementCommand extends Command
{
    protected $signature = 'intentscore:pull';

    protected $description = 'Read new visits and meetings from the IntentScore portal';

    public function handle(PullEngagement $pull): int
    {
        try {
            $result = $pull->handle();
        } catch (PortalException $exception) {
            Log::warning('IntentScore: '.$exception->getMessage());
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("New events: {$result->newEvents}. Proposals with new numbers: {$result->refreshedProposals}.");

        return self::SUCCESS;
    }
}
