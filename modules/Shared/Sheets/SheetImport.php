<?php

namespace Modules\Shared\Sheets;

use Illuminate\Database\Eloquent\Model;

/**
 * Describes how one list is read back from a file. Rows are matched on one text column:
 * a match is updated, anything else is created.
 */
abstract class SheetImport extends SheetExport
{
    /**
     * @return class-string<Model>
     */
    abstract public function model(): string;

    /** The column that identifies a record, such as "email". */
    abstract public function keyColumn(): string;

    /**
     * @return list<string>
     */
    abstract public function requiredColumns(): array;

    /**
     * Same rules as the screen form.
     *
     * @return array<string, mixed>
     */
    abstract public function rules(?Model $existing): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    abstract public function save(?Model $existing, array $attributes): Model;

    /**
     * Turns cell text into the same values the screen form gives.
     *
     * @param  array<string, string|null>  $cells
     * @return array<string, mixed>
     */
    public function attributes(array $cells): array
    {
        if (array_key_exists('is_active', $cells)) {
            if ($cells['is_active'] === null) {
                unset($cells['is_active']);
            } else {
                $cells['is_active'] = YesNo::parse($cells['is_active']);
            }
        }

        return $cells;
    }

    /** Extra line shown in the import box and after a successful import. */
    public function note(): ?string
    {
        return null;
    }
}
