<?php

namespace Tests\Feature\FullFlow;

use Tests\Feature\Demo\DemoContent;

/**
 * What a sensible Claude would answer, made from the ids in the prompt itself. A business with "Small" in its
 * name scores low; one with "Repair" gets a first demo with a serious fault.
 */
class PilotAnswers
{
    public const string PAGE = <<<'HTML'
        <html><head><title>Dairy</title><meta name="viewport" content="width=device-width"></head><body>
        <h1>Our dairy</h1><p>We supply milk to 1,200 homes every morning since 1998.</p>
        <p>Orders are taken on the phone and written in a book by our staff before six in the evening.</p>
        <p>We deliver on Sundays also, and we opened two new shops this year in Kothrud and Baner.</p></body></html>
        HTML;

    /** @return array<string, mixed> */
    public static function for(string $task, string $input): array
    {
        return match ($task) {
            'extract' => ['facts' => [
                self::fact('products_services', 'It supplies milk to 1,200 homes.', 'We supply milk to 1,200 homes every morning'),
                self::fact('workflow', 'Orders are written in a book.', 'Orders are taken on the phone and written in a book'),
                self::fact('growth_signal', 'It opened two new shops this year.', 'we opened two new shops this year in Kothrud and Baner'),
            ]],
            'research' => self::analysis($input),
            'score' => self::score($input),
            'solution' => self::solution($input),
            'demo' => self::demo($input),
            'demo_repair' => [...DemoContent::repair(), 'welcome' => 'See how the morning round could look on one screen.'],
            'proposal' => self::proposal($input),
        };
    }

    /** @return list<array<string, mixed>> What stands between <name> and </name> */
    public static function data(string $input, string $name): array
    {
        preg_match("~<{$name}>\n(.*)\n</{$name}>~sU", $input, $match);

        return json_decode($match[1] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, string> */
    private static function fact(string $topic, string $statement, string $quote): array
    {
        return ['topic' => $topic, 'statement' => $statement, 'page' => 'P1', 'quote' => $quote, 'confidence' => 'high'];
    }

    /** The first claim about this topic, or the uploaded details. */
    private static function claim(string $input, string $topic): string
    {
        return array_column(self::data($input, 'claims'), 'id', 'topic')[$topic] ?? 'U';
    }

    /** @return array<string, mixed> */
    private static function analysis(string $input): array
    {
        return [
            'conclusions' => [
                ['topic' => 'customer_segments', 'statement' => 'Its customers are probably families.', 'basis' => [self::claim($input, 'products_services')], 'confidence' => 'medium'],
                ['topic' => 'revenue_model', 'statement' => 'It probably earns from monthly bills.', 'basis' => [], 'confidence' => 'low'],
            ],
            'opportunities' => [[
                'category' => 'crm',
                'title' => 'Order book on the phone',
                'description' => 'Takes the daily orders.',
                'rationale' => 'Orders are written in a book.',
                'impact' => 'Fewer orders get lost.',
                'basis' => [self::claim($input, 'workflow')],
                'confidence' => 'high',
            ]],
            'conflicts' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function score(string $input): array
    {
        $points = str_contains(self::data($input, 'uploaded_details')['business_name'], 'Small') ? 10 : 90;
        $parts = ['technology_gap', 'business_potential', 'buying_signals', 'project_value', 'competitive_gap', 'decision_maker'];

        return array_fill_keys($parts, ['reason' => 'Orders are written by hand.', 'basis' => [self::claim($input, 'workflow'), 'U'], 'points' => $points]);
    }

    /** @return array<string, mixed> */
    private static function solution(string $input): array
    {
        $module = fn (string $name, string $description, array $integrations, int $developer, int $others): array => [
            'name' => $name,
            'description' => $description,
            'needs' => ['N1'],
            'service' => '',
            'component' => '',
            'fit' => 'new_work',
            'integrations' => $integrations,
            'hours' => ['developer' => $developer, 'designer' => $others, 'tester' => $others, 'project_manager' => $others],
        ];

        return [
            'title' => 'Order system for the dairy',
            'summary' => 'One place for all orders.',
            'needs' => [[
                'id' => 'N1',
                'title' => 'Orders without a paper book',
                'description' => 'Orders get lost.',
                'opportunities' => array_column(self::data($input, 'opportunities'), 'id'),
                'basis' => [self::claim($input, 'workflow')],
            ]],
            'modules' => [$module('Order management', 'Staff enter and follow every order.', [['name' => 'WhatsApp', 'component' => '']], 200, 40)],
            'optional_modules' => [[...$module('Festival offers', 'Sends offers before a festival.', [], 40, 10), 'minimum_prices' => []]],
            'minimum_prices' => self::catalogueIds($input, 'CRM / ERP'),
            'complexity' => 'medium',
            'complexity_reason' => 'Several users.',
            'risks' => [['kind' => 'risk', 'text' => 'Staff may keep using the book.']],
            'assumptions' => ['Staff have phones.'],
            'unrealistic_features' => [],
            'impacts' => [],
            'demo' => [
                'title' => 'Milk order app',
                'summary' => 'Takes the daily milk orders.',
                'screens' => DemoContent::spec()->screens,
                'workflows' => DemoContent::spec()->workflows,
                'simulated' => ['Payment by UPI'],
            ],
        ];
    }

    /** @return list<string> */
    private static function catalogueIds(string $input, string $kind): array
    {
        $prices = self::data($input, 'catalogue')['minimum_prices'];

        return array_column(array_filter($prices, fn (array $price): bool => $price['kind_of_solution'] === $kind), 'id');
    }

    /** @return array<string, mixed> */
    private static function demo(string $input): array
    {
        $needsRepair = str_contains(self::data($input, 'uploaded_details')['business_name'], 'Repair');

        return [
            ...DemoContent::answer(),
            'welcome' => $needsRepair ? 'Our price is only Rs 500.' : 'See how the morning round could look on one screen.',
        ];
    }

    /** @return array<string, mixed> */
    private static function proposal(string $input): array
    {
        $work = self::claim($input, 'workflow');
        $statement = fn (string $section, string $text, string $basis): array => ['section' => $section, 'text' => $text, 'basis' => [$basis]];

        return [
            'statements' => [
                $statement('understanding', 'You bring milk to 1,200 homes.', self::claim($input, 'products_services')),
                $statement('understanding', 'Families are your main customers.', self::claim($input, 'customer_segments')),
                $statement('digital_check', 'We found no way to order online.', $work),
                $statement('opportunity', 'Orders without a paper book save your staff time.', $work),
            ],
            'solution' => 'One place for all orders fits the way your team already works.',
            'benefits' => ['Fewer orders can get lost.', 'Your staff can find each order at once.'],
            'timeline' => ['Agree the final scope.', 'Build and try it together.', 'Go live.'],
            'next_steps' => ['Try the demo.', 'Choose a day for a meeting.'],
        ];
    }
}
