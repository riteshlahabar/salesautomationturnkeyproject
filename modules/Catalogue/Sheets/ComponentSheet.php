<?php

namespace Modules\Catalogue\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalogue\Actions\SaveCatalogueRecord;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Rules\CatalogueRules;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\YesNo;

class ComponentSheet extends SheetImport
{
    public function title(): string
    {
        return 'Components';
    }

    public function columns(): array
    {
        return [
            'name' => 'Name',
            'readiness' => 'Readiness',
            'capabilities' => 'Capabilities',
            'limitations' => 'Limitations',
            'is_active' => 'Active',
        ];
    }

    public function requiredColumns(): array
    {
        return ['name', 'readiness'];
    }

    /**
     * @param  Component  $record
     */
    public function row(Model $record): array
    {
        return [
            'name' => $record->name,
            'readiness' => $record->readiness->getLabel(),
            'capabilities' => (string) $record->capabilities,
            'limitations' => (string) $record->limitations,
            'is_active' => YesNo::text($record->is_active),
        ];
    }

    public function model(): string
    {
        return Component::class;
    }

    public function keyColumn(): string
    {
        return 'name';
    }

    public function attributes(array $cells): array
    {
        $attributes = parent::attributes($cells);

        if ($attributes['readiness'] !== null) {
            $attributes['readiness'] = Readiness::fromLabel($attributes['readiness'])?->value ?? $attributes['readiness'];
        }

        return $attributes;
    }

    public function rules(?Model $existing): array
    {
        return CatalogueRules::component($existing);
    }

    public function save(?Model $existing, array $attributes): Model
    {
        return app(SaveCatalogueRecord::class)->handle($existing ?? new Component, $attributes);
    }

    public function note(): string
    {
        return 'Readiness: '.implode(', ', array_map(fn (Readiness $readiness): string => $readiness->getLabel(), Readiness::cases())).'.';
    }
}
