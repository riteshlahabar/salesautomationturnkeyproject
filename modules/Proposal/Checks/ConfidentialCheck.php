<?php

namespace Modules\Proposal\Checks;

use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\ConfidentialText;

/** Every text that leaves, except the lines about prices that our own code writes. */
class ConfidentialCheck implements ProposalCheck
{
    public function __construct(private readonly ConfidentialText $confidential) {}

    public function label(): string
    {
        return 'Nothing confidential is in the texts';
    }

    public function problems(ProposalVersion $version, ProposalContent $content): array
    {
        $offer = $version->input()->offer;
        $problems = [];

        // Descriptions of modules are cleaned when the text for the portal is made; names are shown as they are.
        foreach ([...$content->texts(), $offer->title, ...array_column([...$offer->modules, ...$offer->optionalModules], 'name')] as $text) {
            $sentence = $this->confidential->firstIn($text);
            $problems[] = $sentence === null ? null : "A client must not read this: \"{$sentence}\"";
        }

        return array_values(array_unique(array_filter($problems)));
    }
}
