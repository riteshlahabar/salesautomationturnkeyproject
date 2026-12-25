<?php

namespace Modules\Solution\Prompts;

use Modules\Research\Prompts\Schema;
use Modules\Solution\Enums\Complexity;
use Modules\Solution\Enums\Fit;
use Modules\Solution\Enums\ImpactMeasure;
use Modules\Solution\Enums\RiskKind;
use Modules\Solution\Enums\Role;

/** The form of the AI's answer. It has no place for a price. */
class SolutionSchema
{
    /** @return array<string, mixed> */
    public static function answer(): array
    {
        return Schema::object([
            'title' => Schema::text('Name of the solution, at most 10 words'),
            'summary' => Schema::text('At most 4 sentences for the owner of the business'),
            'needs' => Schema::list(Schema::object([
                'id' => Schema::text('"N1", "N2" and so on'),
                'title' => Schema::text('At most 10 words'),
                'description' => Schema::text('At most 2 sentences'),
                'opportunities' => Schema::list(Schema::text('Id of an opportunity, like "O5"')),
                'basis' => Schema::basis(),
            ])),
            'modules' => Schema::list(self::module()),
            'optional_modules' => Schema::list(self::module([
                'minimum_prices' => self::minimumPrices('Only when this module is a complete solution of that kind; else empty'),
            ])),
            'minimum_prices' => self::minimumPrices('Every row that fits the solution without its optional modules; empty when none fits'),
            'complexity' => Schema::oneOf(Complexity::cases()),
            'complexity_reason' => Schema::text('One or two short sentences'),
            'risks' => Schema::list(Schema::object([
                'kind' => Schema::oneOf(RiskKind::cases()),
                'text' => Schema::text('One short sentence'),
            ])),
            'assumptions' => Schema::list(Schema::text('One technical assumption in one short sentence')),
            'unrealistic_features' => Schema::list(Schema::object([
                'feature' => Schema::text('At most 10 words'),
                'reason' => Schema::text('One short sentence'),
            ])),
            'impacts' => Schema::list(Schema::object([
                'measure' => Schema::oneOf(ImpactMeasure::cases()),
                'baseline' => Schema::text('What the claims say about today; empty when they say nothing'),
                'assumptions' => Schema::text('One or two short sentences'),
                'method' => Schema::text('How the estimate is made, one short sentence'),
                'range' => Schema::text('A careful range or a direction, such as "10 to 20 percent less"'),
                'limitations' => Schema::text('One short sentence'),
                'basis' => Schema::basis(),
                'confidence' => Schema::confidence(),
            ])),
            'demo' => self::demo(),
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $extra
     * @return array<string, mixed>
     */
    private static function module(array $extra = []): array
    {
        return Schema::object([
            'name' => Schema::text('At most 6 words'),
            'description' => Schema::text('What it does for the business, at most 3 sentences'),
            'needs' => Schema::list(Schema::text('Id of a need above, like "N1"')),
            'service' => Schema::text('Id of the service it belongs to, like "S3", or "" when none fits'),
            'component' => Schema::text('Id of the component it is made from, like "K7", or "" when none fits'),
            'fit' => Schema::oneOf(Fit::cases()),
            'integrations' => Schema::list(Schema::object([
                'name' => Schema::text('Name of the outside service'),
                'component' => Schema::text('Id of the component that connects it, or "" when there is none'),
            ])),
            'hours' => Schema::object(array_combine(
                array_column(Role::cases(), 'value'),
                array_map(fn (Role $role): array => ['type' => 'integer', 'description' => "Hours of work for the {$role->label()}"], Role::cases()),
            )),
            ...$extra,
        ]);
    }

    /** @return array<string, mixed> */
    private static function minimumPrices(string $description): array
    {
        return [...Schema::list(Schema::text('Id of a row, like "P2"')), 'description' => $description];
    }

    /** @return array<string, mixed> */
    private static function demo(): array
    {
        return Schema::object([
            'title' => Schema::text('At most 10 words'),
            'summary' => Schema::text('At most 3 sentences'),
            'screens' => Schema::list(Schema::object([
                'name' => Schema::text('At most 5 words'),
                'purpose' => Schema::text('One short sentence'),
                'elements' => Schema::list(Schema::text('One thing on the screen, such as "Table of orders with a filter by date"')),
            ])),
            'workflows' => Schema::list(Schema::object([
                'name' => Schema::text('At most 6 words'),
                'steps' => Schema::list(Schema::text('One step of the user')),
            ])),
            'simulated' => Schema::list(Schema::text('A feature that the demo only imitates')),
        ]);
    }
}
