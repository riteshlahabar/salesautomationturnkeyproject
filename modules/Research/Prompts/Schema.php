<?php

namespace Modules\Research\Prompts;

use BackedEnum;
use Modules\Research\Enums\Confidence;

/** Short ways to write the JSON schemas; only keywords that Claude's structured output supports. */
class Schema
{
    /**
     * @param  array<string, array<string, mixed>>  $properties  All of them are required
     * @return array<string, mixed>
     */
    public static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $items
     * @return array<string, mixed>
     */
    public static function list(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    /** @return array<string, mixed> */
    public static function text(string $description): array
    {
        return ['type' => 'string', 'description' => $description];
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @return array<string, mixed>
     */
    public static function oneOf(array $cases): array
    {
        return ['type' => 'string', 'enum' => array_column($cases, 'value')];
    }

    /** @return array<string, mixed> */
    public static function confidence(): array
    {
        return self::oneOf(Confidence::cases());
    }

    /** @return array<string, mixed> */
    public static function basis(): array
    {
        return self::list(self::text('Id of a claim that supports this, like "C12", or "U" for the uploaded details'));
    }
}
