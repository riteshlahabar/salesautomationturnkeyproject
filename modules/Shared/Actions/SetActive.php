<?php

namespace Modules\Shared\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SetActive
{
    public function handle(Model $record, bool $active): void
    {
        DB::transaction(fn (): bool => $record->fill(['is_active' => $active])->save());
    }
}
