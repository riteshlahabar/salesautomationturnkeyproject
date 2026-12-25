<?php

namespace Tests\Unit\Ai;

use Modules\Ai\Services\EnumCasing;
use PHPUnit\Framework\TestCase;

class EnumCasingTest extends TestCase
{
    public function test_it_restores_the_spelling_of_the_schema_and_leaves_other_text_alone(): void
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'level' => ['type' => 'string', 'enum' => ['high', 'low']],
                'maybe' => ['anyOf' => [['type' => 'string', 'enum' => ['yes']], ['type' => 'null']]],
                'items' => ['type' => 'array', 'items' => ['type' => 'string', 'const' => 'one two']],
                'note' => ['type' => 'string'],
            ],
        ];
        $answer = json_decode('{"level":"High","maybe":"YES","items":["One Two","three"],"note":"High"}');

        $this->assertSame(
            '{"level":"high","maybe":"yes","items":["one two","three"],"note":"High"}',
            json_encode((new EnumCasing)->restore($answer, $schema)),
        );
    }
}
