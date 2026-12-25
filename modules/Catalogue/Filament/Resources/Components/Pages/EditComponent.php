<?php

namespace Modules\Catalogue\Filament\Resources\Components\Pages;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalogue\Actions\SaveCatalogueRecord;
use Modules\Catalogue\Filament\Resources\Components\ComponentResource;
use Modules\Shared\Filament\EditPage;

class EditComponent extends EditPage
{
    protected static string $resource = ComponentResource::class;

    protected function store(Model $record, array $data): Model
    {
        return app(SaveCatalogueRecord::class)->handle($record, $data);
    }
}
