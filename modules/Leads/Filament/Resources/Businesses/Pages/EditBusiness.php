<?php

namespace Modules\Leads\Filament\Resources\Businesses\Pages;

use Illuminate\Database\Eloquent\Model;
use Modules\Leads\Actions\UpdateBusiness;
use Modules\Leads\Filament\Concerns\ShowsFieldMessages;
use Modules\Leads\Filament\Resources\Businesses\BusinessResource;
use Modules\Leads\Models\Business;
use Modules\Shared\Filament\EditPage;

class EditBusiness extends EditPage
{
    use ShowsFieldMessages;

    protected static string $resource = BusinessResource::class;

    /**
     * @param  Business  $record
     */
    protected function store(Model $record, array $data): Model
    {
        return app(UpdateBusiness::class)->handle($record, $data);
    }
}
