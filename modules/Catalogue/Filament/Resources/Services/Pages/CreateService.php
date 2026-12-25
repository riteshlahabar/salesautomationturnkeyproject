<?php

namespace Modules\Catalogue\Filament\Resources\Services\Pages;

use Modules\Catalogue\Actions\SaveCatalogueRecord;
use Modules\Catalogue\Filament\Resources\Services\ServiceResource;
use Modules\Catalogue\Models\Service;
use Modules\Shared\Filament\CreatePage;

class CreateService extends CreatePage
{
    protected static string $resource = ServiceResource::class;

    protected function store(array $data): Service
    {
        return app(SaveCatalogueRecord::class)->handle(new Service, $data);
    }
}
