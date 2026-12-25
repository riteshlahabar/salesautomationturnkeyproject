<?php

namespace Modules\Research\Services;

use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;

/** What is left of the AI's "basis" after ids that do not exist are taken out. */
final readonly class Evidence
{
    /** @param  list<int>  $claimIds */
    public function __construct(
        public array $claimIds,
        public bool $isBasedOnUpload,
        /** At least one claim that is not an assumption, or the uploaded details. */
        public bool $isSupported,
    ) {}

    /** A conclusion is never a verified fact, whatever the AI says. */
    public function kind(): ClaimKind
    {
        return $this->isSupported ? ClaimKind::Inference : ClaimKind::Assumption;
    }

    public function confidence(Confidence $claimed): Confidence
    {
        return match (true) {
            ! $this->isSupported => Confidence::Low,
            $this->claimIds === [] && $claimed === Confidence::High => Confidence::Medium,
            default => $claimed,
        };
    }
}
