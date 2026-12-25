<?php

namespace Modules\Shared\Sheets;

final class ImportResult
{
    public function __construct(
        public int $created = 0,
        public int $updated = 0,
        public int $unchanged = 0,
    ) {}

    public function summary(): string
    {
        return "{$this->created} added, {$this->updated} updated, {$this->unchanged} unchanged.";
    }
}
