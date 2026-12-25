<?php

namespace Modules\Catalogue\Filament\Resources\Services\Pages;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalogue\Actions\SaveCatalogueRecord;
use Modules\Catalogue\Filament\Resources\Services\ServiceResource;
use Modules\Shared\Filament\EditPage;

class EditService extends EditPage
{
    protected static string $resource = ServiceResource::class;

    protected function store(Model $record, array $data): Model
    {
        return app(SaveCatalogueRecord::class)->handle($record, $data);
    }
}
