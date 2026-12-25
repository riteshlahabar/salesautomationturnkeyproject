<?php

namespace Tests\Unit\Ai;

use Modules\Ai\Services\SchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SchemaValidatorTest extends TestCase
{
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'name' => ['type' => ['string', 'null']],
            'level' => ['type' => 'string', 'enum' => ['high', 'low']],
            'points' => ['type' => 'array', 'items' => ['type' => 'integer'], 'minItems' => 1],
        ],
        'required' => ['name', 'level', 'points'],
        'additionalProperties' => false,
    ];

    public function test_it_accepts_an_answer_that_fits(): void
    {
        $this->assertNull($this->error('{"name":null,"level":"low","points":[1,2]}'));
    }

    #[DataProvider('wrongAnswers')]
    public function test_it_names_the_first_field_that_does_not_fit(string $json, string $error): void
    {
        $this->assertSame($error, $this->error($json));
    }

    /** @return array<string, array{string, string}> */
    public static function wrongAnswers(): array
    {
        return [
            'missing field' => ['{"name":"A","level":"low"}', 'answer.points: missing'],
            'extra field' => ['{"name":"A","level":"low","points":[1],"x":1}', 'answer: unknown field'],
            'wrong type' => ['{"name":5,"level":"low","points":[1]}', 'answer.name: wrong type'],
            'value outside the list' => ['{"name":"A","level":"LOW","points":[1]}', 'answer.level: value not allowed'],
            'wrong item' => ['{"name":"A","level":"low","points":[1,"2"]}', 'answer.points[1]: wrong type'],
            'empty list' => ['{"name":"A","level":"low","points":[]}', 'answer.points: too few items'],
            'list instead of object' => ['[]', 'answer: wrong type'],
        ];
    }

    private function error(string $json): ?string
    {
        return (new SchemaValidator)->firstError(json_decode($json), self::SCHEMA);
    }
}
