<?php

namespace Modules\IntentScore\Data;

use InvalidArgumentException;

/** What the portal needs of one version of a proposal. Money is in paise. */
final readonly class ProposalToPublish
{
    public const array DETAILS = [
        'contact_name', 'website', 'email', 'phone', 'industry',
        'address', 'area', 'city', 'landmark', 'district', 'state', 'pincode',
        'opportunity', 'personalized_message', 'answers',
    ];

    /**
     * Details use the names in DETAILS and are optional, but the portal empties one that is left out.
     * "answers" can hold offer, serve, value and goal.
     *
     * @param  int  $version  Goes up with every change; the content of one version stays the same
     * @param  array<string, string|null|array<string, string|null>>  $details
     */
    public function __construct(
        public int $proposalId,
        public int $version,
        public string $businessName,
        public int $essentialsPricePaise,
        public int $plusPricePaise,
        public string $htmlPage,
        public array $details = [],
    ) {
        $unknown = array_diff(array_keys($details), self::DETAILS);

        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown proposal details: '.implode(', ', $unknown));
        }
    }
}
