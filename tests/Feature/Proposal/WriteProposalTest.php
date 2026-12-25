<?php

namespace Tests\Feature\Proposal;

use Illuminate\Support\Facades\Queue;
use LogicException;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Demo\Events\DemoReady;
use Modules\Leads\Contracts\BusinessUsage;
use Modules\Proposal\Actions\RequestVersion;
use Modules\Proposal\Actions\StartProposal;
use Modules\Proposal\Actions\WriteTexts;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Jobs\WriteProposal;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Support\ProposalUsage;

class WriteProposalTest extends ProposalTestCase
{
    public function test_a_priced_solution_with_a_tested_demo_gets_a_proposal_that_waits(): void
    {
        $version = $this->written();
        $price = $this->solution()->currentPrice;
        $extra = $price->optional_modules[0]['price_paise'];

        $this->assertSame([1, VersionStatus::Waiting], [$version->version, $version->status]);
        $this->assertSame([$price->price_paise, $price->price_paise + $extra], [$version->essentials_price_paise, $version->plus_price_paise]);
        $this->assertSame('Asha Dairy', $version->details['business_name']);
        $this->assertSame('9000000001', $version->details['phone']);

        $message = $version->fields['personalized_message'];
        $this->assertStringStartsWith("You bring milk to 1,200 homes.\nAs we understand it: Families are your main customers.", $message);

        foreach ([
            "What we recommend: Order system for Asha Dairy\nOne place for all orders fits",
            "What is included\n- Order management: Staff enter and follow every order.",
            "Optional extras, not included in the main price\n- Festival offers: Sends offers. (₹",
            "How the work goes\n1. Agree the final scope.\n2. Build",
            'These prices are indicative and subject to final scope.',
            'Choose a day for a meeting.',
        ] as $part) {
            $this->assertStringContainsString($part, $message);
        }

        $this->assertSame('As we understand it: Orders without a paper book save your staff time.', $version->fields['opportunity']);
        $this->assertSame(['serve' => 'As we understand it: Families in Pune.'], $version->fields['answers']);
    }

    public function test_the_ai_sees_nothing_confidential_and_no_price(): void
    {
        $this->claim('The owner decides alone and has little money.', 'inference', 'decision_maker');
        $this->claim('They are a small player.', 'inference', 'market_position');
        $this->claim('Perhaps they want an app.', 'assumption');
        $this->claim('One litre is Rs. 60.');
        $this->business->update(['contact_person' => 'Asha Patil', 'email' => 'asha@example.com']);
        $this->written();

        $request = $this->ai->requestsFor('proposal')[0];
        $this->assertSame($this->business->id, $request->businessId);
        $price = $this->solution()->currentPrice;

        foreach (['little money', 'small player', 'Perhaps', '60', 'Asha Patil', 'asha@example.com', '9000000001', 'price_paise', (string) $price->price_paise, (string) $price->cost_paise] as $secret) {
            $this->assertStringNotContainsString($secret, $request->input);
        }

        $this->assertStringContainsString('1,200 homes', $request->input);
        $this->assertStringContainsString('Festival offers', $request->input);
    }

    public function test_what_the_ai_makes_up_or_must_not_say_is_left_out(): void
    {
        $id = "C{$this->claim->id}";
        $content = $this->written([
            'statements' => [
                $this->statement('understanding', 'You bring milk to 1,200 homes.', [$id]),
                $this->statement('understanding', 'You have 45 drivers.', [$id]),
                $this->statement('understanding', 'You won a prize.', ['C999999']),
                $this->statement('understanding', 'You are the best.', []),
                $this->statement('opportunity', 'An API to your database would help. Orders could be safer.', [$id]),
            ],
            'solution' => 'It fits you. Our cost is low. It costs only ₹50,000.',
            'benefits' => ['Fewer lost orders.', 'We guarantee growth.', 'It takes 150 developer hours.'],
            'timeline' => ['Agree the scope.', 'We build it in 6 weeks.', 'Go live within a month.'],
        ])->writtenContent();

        $this->assertSame(
            ['You bring milk to 1,200 homes.', 'Orders could be safer.', 'It fits you.', 'Fewer lost orders.', 'Agree the scope.', 'Try the demo.', 'Choose a day for a meeting.'],
            $content->texts(),
        );
    }

    public function test_repeated_events_make_no_second_proposal_and_no_second_charge(): void
    {
        $this->written();

        event(new DemoReady($this->solution()->id));
        event(new DemoReady($this->solution()->id));
        event(new DemoReady(999999));

        $this->assertSame([1, 1], [Proposal::count(), ProposalVersion::count()]);
        $this->assertCount(1, $this->ai->requestsFor('proposal'));
    }

    public function test_nothing_starts_without_a_demo_that_may_be_sent(): void
    {
        $solution = $this->solutionWithExtra();

        $this->assertNull(app(StartProposal::class)->handle($this->business->id));
        event(new DemoReady($solution->id));

        $this->assertSame(0, Proposal::count());
    }

    public function test_a_new_price_or_demo_makes_a_new_version_with_the_same_texts_for_free(): void
    {
        $first = $this->written();

        $this->overridePrice(300_000);
        $second = $this->newest();
        $this->assertSame([2, VersionStatus::Waiting, 300_000_00], [$second->version, $second->status, $second->essentials_price_paise]);
        $this->assertSame($first->content, $second->content);
        $this->assertStringContainsString('₹3,00,000 for everything', $second->fields['personalized_message']);

        $this->makeDemo($this->solution(), newRound: true);
        $third = $this->newest();
        $this->assertSame(3, $third->version);
        $this->assertNotSame($second->demo_version_id, $third->demo_version_id);
        $this->assertCount(1, $this->ai->requestsFor('proposal'));
        $this->assertSame($first->refresh()->essentials_price_paise, $first->offer['price_paise']);
    }

    public function test_a_new_solution_is_written_again_in_the_same_proposal(): void
    {
        $this->written();
        $this->dossier = $this->newDossier(version: 2);
        $solution = $this->solutionWithExtra(['title' => 'Better order system']);
        $this->assertSame(1, $this->newest()->version);

        $this->ai->willAnswer('proposal', $this->texts(['statements' => [$this->statement('understanding', 'You write orders in a book.', ["C{$this->claim->id}"])]]));
        $this->makeDemo($solution);

        $version = $this->newest();
        $this->assertSame([2, $solution->id], [$version->version, $version->solution_id]);
        $this->assertStringContainsString('Better order system', $version->fields['personalized_message']);
        $this->assertCount(2, $this->ai->requestsFor('proposal'));
    }

    public function test_a_failure_is_shown_and_only_a_person_tries_again(): void
    {
        $this->ai->willAnswer('proposal', new AiLimitReached('The monthly AI limit is reached.'));
        $this->makeDemo($this->solutionWithExtra());

        $version = $this->newest();
        $this->assertSame([VersionStatus::Failed, 'The monthly AI limit is reached.'], [$version->status, $version->failure_reason]);

        event(new DemoReady($version->solution_id));
        $this->assertCount(1, $this->ai->requestsFor('proposal'));

        $this->ai->willAnswer('proposal', $this->texts());
        app(RequestVersion::class)->handle($version);
        $version->refresh();
        $this->assertSame([1, VersionStatus::Waiting, null], [$version->version, $version->status, $version->failure_reason]);
    }

    public function test_the_job_is_unique_and_never_pays_for_a_written_or_replaced_version(): void
    {
        Queue::fake([WriteProposal::class]);
        $this->makeDemo($this->solutionWithExtra());
        $first = $this->newest();
        event(new DemoReady($first->solution_id));
        Queue::assertPushed(WriteProposal::class, 1);

        $this->overridePrice(300_000);
        app(WriteTexts::class)->handle($first->id);
        $this->assertCount(0, $this->ai->requestsFor('proposal'));

        $this->ai->willAnswer('proposal', new AiUnavailable('Busy.'))->willAnswer('proposal', $this->texts());
        $second = $this->newest();
        $this->assertThrows(fn () => app(WriteTexts::class)->handle($second->id), AiUnavailable::class);
        app(WriteTexts::class)->handle($second->id);
        app(WriteTexts::class)->handle($second->id);
        $this->assertCount(2, $this->ai->requestsFor('proposal'));
        $this->assertSame(VersionStatus::Waiting, $second->refresh()->status);
    }

    public function test_a_written_version_cannot_be_changed(): void
    {
        $version = $this->written();

        $this->assertThrows(fn () => $version->update(['essentials_price_paise' => 100]), LogicException::class);
        $this->assertThrows(fn () => $version->refresh()->update(['fields' => []]), LogicException::class);
    }

    public function test_a_business_with_a_proposal_is_in_use(): void
    {
        $usage = app(ProposalUsage::class);
        $this->assertNull($usage->usedIn($this->business->id));
        $this->written();
        $this->assertSame('1 proposal', $usage->usedIn($this->business->id));
        $this->assertContains(ProposalUsage::class, array_map(get_class(...), iterator_to_array(app()->tagged(BusinessUsage::class))));
    }
}
