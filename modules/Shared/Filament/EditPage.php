<?php

namespace Modules\Shared\Filament;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Filament\Concerns\StopsWhenRefused;

abstract class EditPage extends EditRecord
{
    use StopsWhenRefused;

    /**
     * @param  array<string, mixed>  $data
     */
    abstract protected function store(Model $record, array $data): Model;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->saveOrStop(fn (): Model => $this->store($record, $data));
    }
}
