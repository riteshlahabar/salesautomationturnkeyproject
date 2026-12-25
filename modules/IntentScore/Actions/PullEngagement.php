<?php

namespace Modules\IntentScore\Actions;

use Modules\IntentScore\Data\PullResult;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Repositories\EngagementEventRepository;
use Modules\IntentScore\Services\PortalClient;

/** One run: read the new events page by page, refresh the numbers, then tell the other modules. */
class PullEngagement
{
    public function __construct(
        private readonly PortalClient $portal,
        private readonly EngagementEventRepository $events,
        private readonly StoreEventPage $storePage,
        private readonly RefreshEngagement $refresh,
        private readonly AnnounceEngagement $announce,
    ) {}

    /** @throws PortalException What was read before the problem is kept */
    public function handle(): PullResult
    {
        try {
            return new PullResult($this->readEvents(), $this->refresh->handle());
        } finally {
            $this->announce->handle();
        }
    }

    private function readEvents(): int
    {
        $after = $this->events->feed()->cursor;
        $new = 0;

        for ($page = 0; $page < config('intentscore.pages_per_run'); $page++) {
            $answer = $this->portal->events($after);
            $saved = $this->storePage->handle($after, $answer);
            $new += $saved ?? 0;

            if ($saved === null || ! $answer->hasMore) {
                break;
            }

            $after = $answer->nextAfter;
        }

        return $new;
    }
}
