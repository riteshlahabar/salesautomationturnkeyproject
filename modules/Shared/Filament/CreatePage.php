<?php

namespace Modules\Shared\Filament;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Filament\Concerns\StopsWhenRefused;

abstract class CreatePage extends CreateRecord
{
    use StopsWhenRefused;

    /**
     * @param  array<string, mixed>  $data
     */
    abstract protected function store(array $data): Model;

    public function canCreateAnother(): bool
    {
        return false;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveOrStop(fn (): Model => $this->store($data));
    }
}
