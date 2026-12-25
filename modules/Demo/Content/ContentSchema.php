<?php

namespace Modules\Demo\Content;

use Modules\Demo\Enums\DemoTheme;
use Modules\Research\Prompts\Schema;

/**
 * What the AI fills in: words and sample data, never HTML, styles or script.
 * It is the same for every business, because Claude has to prepare each new schema first.
 */
class ContentSchema
{
    public const FIELD_TYPES = ['text', 'long_text', 'number', 'date', 'phone', 'email', 'choice'];

    /** @return array<string, mixed> */
    public static function answer(): array
    {
        return Schema::object([
            'theme' => Schema::oneOf(DemoTheme::cases()),
            'welcome' => Schema::text('One or two short sentences for the first page'),
            'screens' => Schema::list(Schema::object([
                'id' => Schema::text('Id of the screen, like "S1"'),
                'heading' => Schema::text('At most 8 words'),
                'intro' => Schema::text('One short sentence'),
                'blocks' => Schema::list(['anyOf' => self::blocks()]),
                'menu' => Schema::text('Name in the menu, at most 3 words'),
            ])),
            'workflows' => Schema::list(Schema::object([
                'id' => Schema::text('Id of the workflow, like "W1"'),
                'screen' => Schema::text('Id of the screen it is shown on'),
                'steps' => Schema::list(Schema::object([
                    'text' => Schema::text('Who does what, one short sentence'),
                    'result' => Schema::text('What the demo shows after the step, one short sentence'),
                    'title' => Schema::text('At most 6 words'),
                ])),
                'title' => Schema::text('At most 6 words'),
            ])),
            'simulated' => Schema::list(Schema::object([
                'text' => Schema::text('What is only imitated, at most 15 words'),
                'id' => Schema::text('Id of the feature, like "F1"'),
            ])),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private static function blocks(): array
    {
        $title = Schema::text('At most 6 words');

        return [
            self::block('figures', [
                'items' => Schema::list(Schema::object([
                    'label' => Schema::text('At most 4 words'),
                    'value' => Schema::text('A short number or word'),
                ])),
                'title' => $title,
            ]),
            self::block('chart', [
                'bars' => Schema::list(Schema::object([
                    'label' => Schema::text('At most 3 words'),
                    'amount' => ['type' => 'integer', 'description' => '0 or more'],
                ])),
                'unit' => Schema::text('What is counted, like "orders"'),
                'title' => $title,
            ]),
            self::block('table', [
                'columns' => Schema::list(Schema::text('Heading, without "Status"')),
                'statuses' => Schema::list(Schema::text('Status, in the order a row goes through them')),
                'rows' => Schema::list(Schema::object([
                    'cells' => Schema::list(Schema::text('One value for each heading')),
                    'status' => Schema::text('One of the statuses, or empty'),
                ])),
                'title' => $title,
            ]),
            self::block('cards', [
                'items' => Schema::list(Schema::object([
                    'title' => Schema::text('At most 5 words'),
                    'text' => Schema::text('One short sentence'),
                    'note' => Schema::text('At most 4 words, or empty'),
                ])),
                'action' => Schema::text('Words on the button of each card, at most 3'),
                'title' => $title,
            ]),
            self::block('form', [
                'fields' => Schema::list(Schema::object([
                    'label' => Schema::text('At most 4 words'),
                    'type' => ['type' => 'string', 'enum' => self::FIELD_TYPES],
                    'options' => Schema::list(Schema::text('Only for the type "choice"')),
                    'is_required' => ['type' => 'boolean'],
                ])),
                'result' => Schema::text('Shown after sending, one short sentence'),
                'button' => Schema::text('At most 3 words'),
                'adds_to' => Schema::text('Title of the table that gets the new entry, or empty'),
                'title' => $title,
            ]),
            self::block('note', [
                'text' => Schema::text('At most 3 short sentences'),
                'title' => $title,
            ]),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @return array<string, mixed>
     */
    private static function block(string $kind, array $properties): array
    {
        return Schema::object(['kind' => ['type' => 'string', 'const' => $kind], ...$properties]);
    }
}
