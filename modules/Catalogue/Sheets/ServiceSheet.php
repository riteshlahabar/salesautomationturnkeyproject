<?php

namespace Modules\Catalogue\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalogue\Actions\SaveCatalogueRecord;
use Modules\Catalogue\Models\Service;
use Modules\Catalogue\Rules\CatalogueRules;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\YesNo;

class ServiceSheet extends SheetImport
{
    public function title(): string
    {
        return 'Services';
    }

    public function columns(): array
    {
        return ['name' => 'Name', 'description' => 'Description', 'is_active' => 'Active'];
    }

    public function requiredColumns(): array
    {
        return ['name'];
    }

    /**
     * @param  Service  $record
     */
    public function row(Model $record): array
    {
        return [
            'name' => $record->name,
            'description' => (string) $record->description,
            'is_active' => YesNo::text($record->is_active),
        ];
    }

    public function model(): string
    {
        return Service::class;
    }

    public function keyColumn(): string
    {
        return 'name';
    }

    public function rules(?Model $existing): array
    {
        return CatalogueRules::service($existing);
    }

    public function save(?Model $existing, array $attributes): Model
    {
        return app(SaveCatalogueRecord::class)->handle($existing ?? new Service, $attributes);
    }
}
