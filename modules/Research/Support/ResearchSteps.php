<?php

namespace Modules\Research\Support;

use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Research\Repositories\DossierRepository;

class ResearchSteps implements BusinessStepSource
{
    public function __construct(private readonly DossierRepository $dossiers) {}

    public function businessesAt(BusinessStatus $status): array
    {
        return match ($status) {
            BusinessStatus::NotQualified => $this->dossiers->researchedBusinesses(isQualified: false),
            BusinessStatus::Qualified => $this->dossiers->researchedBusinesses(isQualified: true),
            default => [],
        };
    }
}
