<?php

namespace Modules\Leads\Filament\Resources\Businesses\Pages;

use Modules\Leads\Actions\CreateBusiness;
use Modules\Leads\Filament\Concerns\ShowsFieldMessages;
use Modules\Leads\Filament\Resources\Businesses\BusinessResource;
use Modules\Leads\Models\Business;
use Modules\Shared\Filament\CreatePage;

class CreateBusinessPage extends CreatePage
{
    use ShowsFieldMessages;

    protected static string $resource = BusinessResource::class;

    protected function store(array $data): Business
    {
        return app(CreateBusiness::class)->handle($data);
    }
}
