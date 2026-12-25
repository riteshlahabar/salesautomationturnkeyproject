<?php

namespace Modules\Proposal\Checks;

use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Models\ProposalVersion;

/** One problem is enough to stop the approval. */
interface ProposalCheck
{
    public function label(): string;

    /** @return list<string> Why it may not be approved, for the person who reads it */
    public function problems(ProposalVersion $version, ProposalContent $content): array;
}
