<?php

namespace Modules\Proposal\Services;

use Modules\Proposal\Data\ProposalInput;
use Modules\Proposal\Models\ProposalVersion;

/** Says what has changed since a version was made. Such a version may not be approved or sent any more. */
class Freshness
{
    public function __construct(private readonly InputReader $inputs) {}

    public function problem(ProposalVersion $version): ?string
    {
        return $this->difference($version, $this->inputs->read($version->proposal->business));
    }

    public function difference(ProposalVersion $version, ?ProposalInput $now): ?string
    {
        $made = $version->input();

        return match (true) {
            $now === null => 'The solution has changed and has no demo yet that can be sent.',
            $now->offer->scope() !== $made->offer->scope() => 'The solution has changed.',
            $now->offer->toArray() !== $made->offer->toArray() => 'The price has changed.',
            $now->demoVersionId !== $made->demoVersionId => 'There is a newer demo.',
            $now->details !== $made->details => 'The details of the business have changed.',
            default => null,
        };
    }
}
