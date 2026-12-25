<?php

namespace Modules\Research\Services;

use Modules\Research\Repositories\DossierRepository;

/** For the Demo module: the main colours of a business's own website. */
class WebsiteColours
{
    public function __construct(private readonly DossierRepository $dossiers) {}

    /** @return list<string> Hex values, the most used first; empty when there is no website or it has no clear colour */
    public function ofBusiness(int $businessId): array
    {
        return $this->dossiers->newestWithWebsiteRead($businessId)->website_colours ?? [];
    }
}
