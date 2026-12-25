<?php

namespace Modules\Research\Services;

use Illuminate\Support\Collection;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Models\ResearchClaim;

class EvidenceResolver
{
    /**
     * @param  list<string>  $basis  Ids given by the AI: "C12" or "U"
     * @param  Collection<int, ResearchClaim>  $claims  The claims of this dossier, by id
     */
    public function resolve(array $basis, Collection $claims): Evidence
    {
        $ids = [];

        foreach ($basis as $reference) {
            if (preg_match('/^\s*C(\d{1,18})\s*$/i', $reference, $match) === 1 && $claims->has((int) $match[1])) {
                $ids[] = (int) $match[1];
            }
        }

        $ids = array_values(array_unique($ids));
        $isBasedOnUpload = in_array('U', array_map(fn (string $reference): string => strtoupper(trim($reference)), $basis), true);
        $hasRealClaim = $claims->only($ids)->contains(fn (ResearchClaim $claim): bool => $claim->kind !== ClaimKind::Assumption);

        return new Evidence($ids, $isBasedOnUpload, $isBasedOnUpload || $hasRealClaim);
    }
}
