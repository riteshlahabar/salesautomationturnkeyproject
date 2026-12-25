<?php

namespace Modules\IntentScore\Actions;

use Illuminate\Support\Facades\Log;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Exceptions\ProposalNotInPortal;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Modules\IntentScore\Services\PortalClient;

/** Gets the newest numbers of the proposals that had new events. */
class RefreshEngagement
{
    public function __construct(
        private readonly PortalClient $portal,
        private readonly SentProposalRepository $proposals,
    ) {}

    /**
     * @return int How many proposals have new numbers
     *
     * @throws PortalException When the portal cannot be used at all; the rest follows in the next run
     */
    public function handle(): int
    {
        $refreshed = 0;

        foreach ($this->proposals->withOldNumbers(config('intentscore.refreshes_per_run')) as $proposal) {
            try {
                $this->proposals->saveEngagement($proposal, $this->portal->engagement($proposal->external_id));
                $refreshed++;
            } catch (ProposalNotInPortal) {
                Log::warning('IntentScore: no numbers, the portal does not know this proposal.', ['external_id' => $proposal->external_id]);
                $this->proposals->stopRefreshing($proposal);
            } catch (PortalInvalidAnswer $exception) {
                Log::warning('IntentScore: '.$exception->getMessage(), ['external_id' => $proposal->external_id]);
                $this->proposals->moveToEnd($proposal);
            } catch (PortalUnavailable $exception) {
                $this->proposals->moveToEnd($proposal);

                throw $exception;
            }
        }

        return $refreshed;
    }
}
