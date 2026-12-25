<?php

namespace Modules\IntentScore\Data;

/** Where a proposal is in the portal. The url is the private link of the client. */
final readonly class PublishedProposal
{
    public function __construct(
        public int $portalId,
        public string $reference,
        public string $url,
    ) {}
}
