<?php

namespace Modules\Proposal\Checks;

use Illuminate\Support\Arr;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\ClientClaims;
use Modules\Proposal\Services\Numbers;
use Modules\Proposal\Services\StatementEvidence;

/** Everything we say about the business is in the research, and nothing uncertain is shown as a fact. */
class ResearchCheck implements ProposalCheck
{
    public function __construct(
        private readonly ClientClaims $claims,
        private readonly StatementEvidence $evidence,
    ) {}

    public function label(): string
    {
        return 'What we say about the business is in the research';
    }

    public function problems(ProposalVersion $version, ProposalContent $content): array
    {
        $claims = $this->claims->forSolution($version->solution_id);
        $problems = [];

        foreach ($content->statements as $statement) {
            $problem = $this->evidence->problem($statement, $claims, $version->details);
            $problems[] = $problem === null ? null : "\"{$statement->text}\" {$problem}.";
        }

        $sources = [...$claims->pluck('statement'), ...$version->details, json_encode(Arr::except($version->input()->offer->scope(), 'solution_id'), JSON_UNESCAPED_UNICODE)];

        foreach ([$content->solution, ...$content->benefits] as $text) {
            $number = Numbers::firstUnknown($text, $sources);
            $problems[] = $number === null ? null : "\"{$text}\" has the number {$number}, which is not in the research or the solution.";
        }

        return array_values(array_filter($problems));
    }
}
