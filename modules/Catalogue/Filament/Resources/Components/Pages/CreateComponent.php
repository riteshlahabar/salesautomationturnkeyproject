<?php

namespace Modules\Catalogue\Filament\Resources\Components\Pages;

use Modules\Catalogue\Actions\SaveCatalogueRecord;
use Modules\Catalogue\Filament\Resources\Components\ComponentResource;
use Modules\Catalogue\Models\Component;
use Modules\Shared\Filament\CreatePage;

class CreateComponent extends CreatePage
{
    protected static string $resource = ComponentResource::class;

    protected function store(array $data): Component
    {
        return app(SaveCatalogueRecord::class)->handle(new Component, $data);
    }
}
