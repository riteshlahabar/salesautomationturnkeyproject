<?php

namespace Modules\Ai\Services;

use stdClass;

/** Checks an answer against the JSON schema keywords that Claude's structured output supports. */
class SchemaValidator
{
    /**
     * @param  array<string, mixed>  $schema
     * @return string|null Where and why it does not fit, or null when it does
     */
    public function firstError(mixed $value, array $schema, string $path = 'answer'): ?string
    {
        if (isset($schema['anyOf'])) {
            foreach ($schema['anyOf'] as $option) {
                if ($this->firstError($value, $option, $path) === null) {
                    return null;
                }
            }

            return "{$path}: fits none of the allowed forms";
        }

        if (isset($schema['type']) && ! $this->hasType($value, (array) $schema['type'])) {
            return "{$path}: wrong type";
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return "{$path}: value not allowed";
        }

        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return "{$path}: value not allowed";
        }

        return match (true) {
            $value instanceof stdClass => $this->firstObjectError($value, $schema, $path),
            is_array($value) => $this->firstListError($value, $schema, $path),
            default => null,
        };
    }

    /** @param  array<string, mixed>  $schema */
    private function firstObjectError(stdClass $value, array $schema, string $path): ?string
    {
        $fields = get_object_vars($value);
        $known = $schema['properties'] ?? [];

        foreach ($schema['required'] ?? [] as $name) {
            if (! array_key_exists($name, $fields)) {
                return "{$path}.{$name}: missing";
            }
        }

        foreach ($fields as $name => $field) {
            if (! isset($known[$name])) {
                return "{$path}: unknown field";
            }

            $error = $this->firstError($field, $known[$name], "{$path}.{$name}");

            if ($error !== null) {
                return $error;
            }
        }

        return null;
    }

    /**
     * @param  list<mixed>  $value
     * @param  array<string, mixed>  $schema
     */
    private function firstListError(array $value, array $schema, string $path): ?string
    {
        if (count($value) < ($schema['minItems'] ?? 0)) {
            return "{$path}: too few items";
        }

        foreach ($value as $index => $item) {
            $error = $this->firstError($item, $schema['items'] ?? [], "{$path}[{$index}]");

            if ($error !== null) {
                return $error;
            }
        }

        return null;
    }

    /** @param  list<string>  $types */
    private function hasType(mixed $value, array $types): bool
    {
        foreach ($types as $type) {
            $matches = match ($type) {
                'object' => $value instanceof stdClass,
                'array' => is_array($value),
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'null' => $value === null,
                default => false,
            };

            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
