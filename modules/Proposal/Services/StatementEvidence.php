<?php

namespace Modules\Proposal\Services;

use Illuminate\Support\Collection;
use Modules\Proposal\Data\Statement;
use Modules\Proposal\Enums\Section;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Services\EvidenceResolver;

/** Ties what we say about a business to its research. Only code decides what is a fact. */
class StatementEvidence
{
    public function __construct(private readonly EvidenceResolver $evidence) {}

    /**
     * @param  list<string>  $basis  "C12", or "U" for the uploaded details
     * @param  Collection<int, ResearchClaim>  $claims
     */
    public function statement(Section $section, string $text, array $basis, Collection $claims): Statement
    {
        $evidence = $this->evidence->resolve($basis, $claims);

        return new Statement(
            $section,
            $text,
            $evidence->claimIds,
            $evidence->isBasedOnUpload,
            $this->isFact($section, $evidence->claimIds, $evidence->isBasedOnUpload, $claims),
        );
    }

    /**
     * @param  Collection<int, ResearchClaim>  $claims
     * @param  array<string, string|null>  $details  Of the business
     */
    public function problem(Statement $statement, Collection $claims, array $details): ?string
    {
        $known = $claims->only($statement->claimIds);

        if ($known->count() !== count($statement->claimIds) || ($known->isEmpty() && ! $statement->isFromUpload)) {
            return 'is not backed by the research';
        }

        if ($statement->isFact && ! $this->isFact($statement->section, $statement->claimIds, $statement->isFromUpload, $claims)) {
            return 'is shown as a fact, but the research only infers it';
        }

        $number = Numbers::firstUnknown($statement->text, [
            ...$known->pluck('statement')->all(),
            ...$known->pluck('quote')->all(),
            ...($statement->isFromUpload ? $details : [$details['business_name']]),
        ]);

        return $number === null ? null : "has the number {$number}, which is not in the research behind it";
    }

    /**
     * @param  list<int>  $claimIds
     * @param  Collection<int, ResearchClaim>  $claims
     */
    private function isFact(Section $section, array $claimIds, bool $isFromUpload, Collection $claims): bool
    {
        return $section->canBeFact()
            && $claimIds !== []
            && ! $isFromUpload
            && $claims->only($claimIds)->every(fn (ResearchClaim $claim): bool => $claim->kind === ClaimKind::VerifiedFact);
    }
}
