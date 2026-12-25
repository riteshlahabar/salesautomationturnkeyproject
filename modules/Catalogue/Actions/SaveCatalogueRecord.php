<?php

namespace Modules\Catalogue\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\Service;

class SaveCatalogueRecord
{
    /**
     * @template TRecord of Service|Component
     *
     * @param  TRecord  $record
     * @param  array<string, mixed>  $data  already validated
     * @return TRecord
     */
    public function handle(Service|Component $record, array $data): Service|Component
    {
        DB::transaction(fn (): bool => $record->fill($data)->save());

        return $record;
    }
}
