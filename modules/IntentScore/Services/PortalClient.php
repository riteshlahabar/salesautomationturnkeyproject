<?php

namespace Modules\IntentScore\Services;

use Modules\IntentScore\Data\Engagement;
use Modules\IntentScore\Data\EventPage;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Data\PublishedProposal;
use Modules\IntentScore\Exceptions\PortalException;

/** The three calls of the portal's private API (docs/private-api.md in its repository). */
class PortalClient
{
    public function __construct(
        private readonly PortalTransport $transport,
        private readonly ProposalPayload $payload,
        private readonly ProposalAnswer $proposalAnswer,
        private readonly EventAnswer $eventAnswer,
    ) {}

    /** @throws PortalException */
    public function publish(ProposalToPublish $proposal, string $externalId): PublishedProposal
    {
        $json = $this->payload->json($proposal, $externalId);

        return $this->proposalAnswer->published($this->transport->post('proposals', $json), $externalId);
    }

    /** @throws PortalException */
    public function engagement(string $externalId): Engagement
    {
        return $this->proposalAnswer->engagement($this->transport->get('proposals/'.rawurlencode($externalId)), $externalId);
    }

    /**
     * @param  string|null  $after  The cursor of the last page, null at the very start
     *
     * @throws PortalException
     */
    public function events(?string $after): EventPage
    {
        return $this->eventAnswer->page($this->transport->get('events', $after === null ? [] : ['after' => $after]), $after);
    }
}
