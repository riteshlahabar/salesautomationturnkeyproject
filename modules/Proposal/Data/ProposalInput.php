<?php

namespace Modules\Proposal\Data;

/** What a version is made from. When one of these changes, the version is out of date. */
final readonly class ProposalInput
{
    /** @param  array<string, string|null>  $details  Of the business, by the names of the portal */
    public function __construct(
        public Offer $offer,
        public int $demoVersionId,
        public array $details,
    ) {}
}
