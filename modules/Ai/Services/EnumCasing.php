<?php

namespace Modules\Ai\Services;

use stdClass;

/**
 * Claude 5.5 and earlier may change capital letters in a fixed value ("High" for "high").
 * This puts the schema's own spelling back, so such an answer is not paid for twice.
 */
class EnumCasing
{
    /** @param  array<string, mixed>  $schema */
    public function restore(mixed $value, array $schema): mixed
    {
        foreach ($schema['anyOf'] ?? [] as $option) {
            $value = $this->restore($value, $option);
        }

        if (is_string($value)) {
            return $this->spelling($value, $schema['enum'] ?? (array) ($schema['const'] ?? []));
        }

        if (is_array($value) && isset($schema['items'])) {
            return array_map(fn (mixed $item): mixed => $this->restore($item, $schema['items']), $value);
        }

        if ($value instanceof stdClass) {
            foreach ($schema['properties'] ?? [] as $name => $property) {
                if (property_exists($value, $name)) {
                    $value->{$name} = $this->restore($value->{$name}, $property);
                }
            }
        }

        return $value;
    }

    /** @param  list<mixed>  $allowed */
    private function spelling(string $value, array $allowed): string
    {
        if (in_array($value, $allowed, true)) {
            return $value;
        }

        foreach ($allowed as $option) {
            if (is_string($option) && mb_strtolower($option) === mb_strtolower($value)) {
                return $option;
            }
        }

        return $value;
    }
}
