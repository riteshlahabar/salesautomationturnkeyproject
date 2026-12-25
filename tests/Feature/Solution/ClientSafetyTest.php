<?php

namespace Tests\Feature\Solution;

use Modules\Catalogue\Enums\Readiness;
use Modules\Demo\Contracts\DemoSpecSource;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Models\Solution;
use Modules\Solution\Services\ClientView;

class ClientSafetyTest extends SolutionTestCase
{
    private const array LEAKS = [
        'We do it at a cost of ₹58,000.', 'It takes 150 developer hours.', 'Our margin is 40 percent.', 'The minimum price is low.',
        'It uses component K7.', 'This part is research-stage.', 'See https://evil.example now.', 'Pay Rs. 500 per month.',
    ];

    public function test_the_client_sees_the_solution_and_its_price(): void
    {
        $view = $this->app->make(ClientView::class)->forSolution($this->fullSolution()->id);

        $this->assertSame(['Order system for Asha Dairy', 'One place for all orders.'], [$view->title, $view->summary]);
        $this->assertSame([['title' => 'Orders without a paper book', 'description' => 'Orders get lost.']], $view->needs);
        $this->assertSame([['name' => 'Order management', 'description' => 'Staff enter and follow every order.']], $view->modules);
        $this->assertSame(['name', 'description', 'price_paise'], array_keys($view->optionalModules[0]));
        $this->assertSame($view->pricePaise, array_sum(array_column($view->milestones, 'amount_paise')));
        $this->assertSame(0, $view->pricePaise % 100);
    }

    public function test_nothing_internal_leaks_to_the_client_or_the_demo(): void
    {
        $solution = $this->fullSolution();
        $price = $solution->currentPrice;
        $view = json_encode($this->app->make(ClientView::class)->forSolution($solution->id), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $demo = json_encode($this->app->make(DemoSpecSource::class)->forSolution($solution->id), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $internal = [
            $price->cost_paise, $price->gross_margin_paise, $price->gross_margin_basis_points, $price->minimum_price_paise,
            $price->target_close_paise, $price->negotiation_low_paise, $price->optional_modules[0]['cost_paise'],
            '58,000', '150', 'evil', 'K7', 'Rs.', 'Secret risk', 'Secret assumption', 'Secret doubt', 'Secret reason', 'Secret component', 'Secret kind', 'Research-stage',
        ];

        foreach ($internal as $secret) {
            $this->assertStringNotContainsString((string) $secret, $view);
            $this->assertStringNotContainsString((string) $secret, $demo);
        }

        foreach (['cost', 'hour', 'margin', 'minimum', 'negotiat', 'target', 'risk', 'flag', 'fit', 'readiness', 'claim', 'component'] as $word) {
            $this->assertStringNotContainsStringIgnoringCase($word, $view);
            $this->assertStringNotContainsStringIgnoringCase($word, $demo);
        }

        $this->assertStringNotContainsStringIgnoringCase('price', $demo);
        $this->assertStringNotContainsString((string) $price->price_paise, $demo);
    }

    public function test_there_is_no_view_without_a_price(): void
    {
        $solution = $this->solve();

        $this->assertThrows(fn () => $this->app->make(ClientView::class)->forSolution($solution->id), ActionRefused::class);
    }

    public function test_the_demo_gets_a_complete_specification(): void
    {
        $this->minimumPrice();
        $solution = $this->solve(['modules' => [$this->module(['integrations' => [['name' => 'WhatsApp', 'component' => '']]])]]);

        $spec = $this->app->make(DemoSpecSource::class)->forSolution($solution->id);

        $this->assertSame([$solution->id, $this->business->id, 'Asha Dairy orders', 'See all orders.'], [$spec->solutionId, $spec->businessId, $spec->title, $spec->summary]);
        $this->assertSame([['name' => 'Orders', 'purpose' => 'Follow orders.', 'elements' => ['Table of orders']]], $spec->screens);
        $this->assertSame([['name' => 'New order', 'steps' => ['Open the form', 'Save it']]], $spec->workflows);
        $this->assertSame(['WhatsApp', 'Sending messages'], $spec->simulated);
    }

    public function test_a_demo_without_screens_is_made_from_the_modules(): void
    {
        $this->minimumPrice();
        $solution = $this->solve([
            'optional_modules' => [$this->optionalModule()],
            'demo' => ['title' => '', 'summary' => '', 'screens' => [], 'workflows' => [], 'simulated' => []],
        ]);

        $spec = $this->app->make(DemoSpecSource::class)->forSolution($solution->id);

        $this->assertSame(['Order management'], array_column($spec->screens, 'name'));
        $this->assertSame($solution->title, $spec->title);
    }

    /** The AI writes something forbidden in every text that leaves the house. */
    private function fullSolution(): Solution
    {
        $leak = ' '.implode(' ', self::LEAKS);
        $component = $this->catalogueComponent(Readiness::ResearchStage, 'Secret component');
        $minimum = $this->minimumPrice('Secret kind', 123_457);
        $dirty = fn (array $module): array => [...$module, 'name' => $module['name'].' (K7)', 'description' => $module['description'].$leak, 'component' => "K{$component->id}"];

        return $this->solve([
            'title' => 'Order system for Asha Dairy (N1, U)',
            'summary' => 'One place for all orders.'.$leak,
            'needs' => [$this->need(['description' => 'Orders get lost.'.$leak])],
            'modules' => [$dirty($this->module())],
            'optional_modules' => [$dirty($this->optionalModule())],
            'minimum_prices' => ["P{$minimum->id}"],
            'complexity_reason' => 'Secret reason',
            'risks' => [['kind' => 'risk', 'text' => 'Secret risk']],
            'assumptions' => ['Secret assumption'],
            'unrealistic_features' => [['feature' => 'Secret doubt', 'reason' => 'No.']],
            'impacts' => [[
                'measure' => 'manual_errors', 'baseline' => 'Orders are in a book.', 'assumptions' => 'All use it.'.$leak, 'method' => 'Comparison.',
                'range' => 'Fewer', 'limitations' => 'Not measured.', 'basis' => ["C{$this->claim->id}"], 'confidence' => 'low',
            ]],
            'demo' => [
                'title' => 'Asha Dairy orders',
                'summary' => 'See all orders.'.$leak,
                'screens' => [['name' => 'Orders', 'purpose' => 'Follow orders.'.$leak, 'elements' => ['Table of orders', ...self::LEAKS]]],
                'workflows' => [['name' => 'New order', 'steps' => ['Open the form', ...self::LEAKS]]],
                'simulated' => ['Sending messages', ...self::LEAKS],
            ],
        ]);
    }
}
