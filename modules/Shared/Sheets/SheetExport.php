<?php

namespace Modules\Shared\Sheets;

use Illuminate\Database\Eloquent\Model;

/**
 * Describes how one list is written to a file.
 */
abstract class SheetExport
{
    /**
     * Column key => heading.
     *
     * @return array<string, string>
     */
    abstract public function columns(): array;

    /**
     * Column key => cell value.
     *
     * @return array<string, string|int>
     */
    abstract public function row(Model $record): array;

    /** Plural name, used for the file name and messages. */
    abstract public function title(): string;

    /**
     * Relations that row() needs.
     *
     * @return list<string>
     */
    public function relations(): array
    {
        return [];
    }
}
