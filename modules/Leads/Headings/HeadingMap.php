<?php

namespace Modules\Leads\Headings;

use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Support\BusinessFields;
use Modules\Leads\Support\BusinessInput;

/**
 * Knows which column of the file holds which field. Unknown columns are left out.
 */
final readonly class HeadingMap
{
    /**
     * @param  array<int|string, string>  $fields  column key => field
     */
    private function __construct(private array $fields) {}

    /**
     * @param  array<int|string, mixed>  $headings
     *
     * @throws UnusableSheet
     */
    public static function from(array $headings): self
    {
        $fields = [];
        $problems = [];

        foreach ($headings as $column => $heading) {
            $field = HeadingAliases::field((string) BusinessInput::text($heading));

            if ($field === null) {
                continue;
            }

            if (in_array($field, $fields, true)) {
                $problems[] = 'More than one column is for "'.BusinessFields::LABELS[$field].'". Keep only one.';
            }

            $fields[$column] = $field;
        }

        foreach (array_diff(BusinessFields::REQUIRED, $fields) as $missing) {
            $problems[] = 'The column "'.BusinessFields::LABELS[$missing].'" is missing.';
        }

        return $problems === [] ? new self($fields) : throw new UnusableSheet(array_values(array_unique($problems)));
    }

    /**
     * @param  array<int|string, mixed>  $cells
     * @return array<string, string|null>|null clean values of all 13 fields, null for a blank row
     */
    public function read(array $cells): ?array
    {
        $values = [];

        foreach ($this->fields as $column => $field) {
            $values[$field] = $cells[$column] ?? null;
        }

        $clean = BusinessInput::clean($values);

        return array_filter($clean, fn (?string $value): bool => $value !== null) === [] ? null : $clean;
    }
}
