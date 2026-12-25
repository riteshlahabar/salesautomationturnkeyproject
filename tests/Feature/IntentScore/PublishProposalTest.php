<?php

namespace Tests\Feature\IntentScore;

use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Modules\IntentScore\Contracts\ProposalSource;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Exceptions\ProposalRefused;
use Modules\IntentScore\Exceptions\VersionOutdated;
use Modules\IntentScore\Jobs\SendProposal;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Models\SentVersion;
use Modules\IntentScore\Services\ProposalPublisher;

class PublishProposalTest extends IntentScoreTestCase
{
    public function test_it_sends_whole_rupees_and_saves_the_link_and_version(): void
    {
        $this->freezeSecond();
        Http::fake([self::API.'proposals' => Http::response($this->publishedAnswer(), 201)]);

        $published = app(ProposalPublisher::class)->publish($this->proposal(details: [
            'city' => 'Pune', 'email' => null, 'answers' => ['offer' => 'Pet care'],
        ]));

        $this->assertSame([37, 'TK-0035', 'https://portal.test/35/bark-bath'], [$published->portalId, $published->reference, $published->url]);
        Http::assertSent(fn (Request $request): bool => $request->data() === [
            'external_id' => 'proposal-7', 'business_name' => 'Bark & Bath', 'essentials_price' => 15500, 'plus_price' => 125000,
            'html_page' => '<!DOCTYPE html><p>नमस्ते</p>', 'city' => 'Pune', 'answers' => ['offer' => 'Pet care'],
        ]);

        $sent = SentProposal::sole();
        $this->assertSame([7, 'proposal-7', 37, 'https://portal.test/35/bark-bath'], [$sent->proposal_id, $sent->external_id, $sent->portal_id, $sent->url]);
        $this->assertSame(1, $sent->latestVersion->version);
        $this->assertTrue($sent->latestVersion->sent_at->equalTo(now()));
    }

    public function test_an_amount_that_is_not_a_whole_rupee_is_refused_and_not_rounded(): void
    {
        Http::fake();

        try {
            app(ProposalPublisher::class)->publish($this->proposal(plus: 12_500_050));
            $this->fail('The amount was accepted.');
        } catch (ProposalRefused $exception) {
            $this->assertSame(['plus_price' => 'The price ₹1,25,000.50 is not a whole number of rupees.'], $exception->errors);
        }

        Http::assertNothingSent();
    }

    public function test_a_page_that_is_not_utf8_is_refused(): void
    {
        Http::fake();
        $this->expectException(ProposalRefused::class);

        app(ProposalPublisher::class)->publish($this->proposal(html: "<p>\xB1</p>"));
    }

    public function test_a_misspelled_detail_is_not_dropped_silently(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->proposal(details: ['town' => 'Pune']);
    }

    public function test_the_same_proposal_again_keeps_the_link_and_the_first_time(): void
    {
        Http::fake([self::API.'proposals' => Http::response($this->publishedAnswer())]);

        $first = $this->publish();
        $sentAt = SentVersion::sole()->sent_at;
        $this->travel(1)->hours();

        $this->assertEquals($first, $this->publish());
        $this->assertTrue(SentVersion::sole()->sent_at->equalTo($sentAt));
        $this->assertSame(1, SentProposal::count());
    }

    public function test_an_older_version_never_replaces_a_newer_one(): void
    {
        Http::fake([self::API.'proposals' => Http::response($this->publishedAnswer())]);
        $this->publish(2);

        try {
            $this->publish(1);
            $this->fail('The old version was sent.');
        } catch (VersionOutdated) {
            Http::assertSentCount(1);
        }
    }

    public function test_a_second_sending_at_the_same_time_waits_its_turn(): void
    {
        config(['intentscore.sending_lock_wait_seconds' => 0]);
        $second = null;

        $this->duringFirstRequest(function () use (&$second): void {
            $second = rescue(fn () => $this->publish(2), fn ($error) => $error, false);
        });

        $this->publish(1);

        $this->assertInstanceOf(PortalUnavailable::class, $second);
        Http::assertSentCount(1);
        $this->assertSame([1], SentVersion::pluck('version')->all());
    }

    public function test_two_at_once_without_a_shared_lock_still_give_one_proposal_and_one_link(): void
    {
        $second = null;

        $this->duringFirstRequest(function () use (&$second): void {
            Cache::lock('intentscore:send:7')->forceRelease();
            $second = $this->publish();
        });

        $this->assertEquals($this->publish(), $second);
        $this->assertSame([1, 1], [SentProposal::count(), SentVersion::count()]);
    }

    public function test_the_job_sends_the_version_it_was_made_for(): void
    {
        $this->bindSource();
        Http::fake([self::API.'proposals' => Http::response($this->publishedAnswer())]);

        SendProposal::dispatch(7, 3);

        $this->assertSame(3, SentProposal::sole()->latestVersion->version);
    }

    public function test_the_same_version_is_queued_once_but_a_newer_one_is_not_dropped(): void
    {
        Queue::fake();

        SendProposal::dispatch(7, 1);
        SendProposal::dispatch(7, 1);
        SendProposal::dispatch(7, 2);

        Queue::assertPushedTimes(SendProposal::class, 2);
    }

    public function test_the_job_tries_again_when_the_portal_is_away(): void
    {
        $this->bindSource();
        Http::fake([self::API.'proposals' => Http::response('', 503)]);

        $job = (new SendProposal(7, 1))->withFakeQueueInteractions();

        $this->assertThrows(fn () => app()->call($job->handle(...)), PortalUnavailable::class);
        $job->assertNotFailed();
    }

    public function test_the_job_stops_at_once_when_the_proposal_is_wrong(): void
    {
        $this->bindSource();
        Http::fake([self::API.'proposals' => Http::response(['errors' => ['email' => ['Wrong email.']]], 422)]);

        $job = (new SendProposal(7, 1))->withFakeQueueInteractions();
        app()->call($job->handle(...));

        $job->assertFailedWith(ProposalRefused::class);
    }

    public function test_the_reason_of_a_failure_is_saved_and_cleared_by_a_success(): void
    {
        Http::fake([self::API.'proposals' => Http::response($this->publishedAnswer())]);

        (new SendProposal(7, 1))->failed(new ProposalRefused(['email' => 'Wrong email.']));
        $this->assertSame('The proposal cannot be sent: Wrong email.', SentProposal::sole()->failure_reason);

        (new SendProposal(7, 1))->failed(new InvalidArgumentException('SQL secret'));
        $this->assertStringNotContainsString('secret', SentProposal::sole()->failure_reason);

        $this->publish();
        $this->assertNull(SentProposal::sole()->failure_reason);

        (new SendProposal(7, 1))->failed(new PortalUnavailable('Late.'));
        $this->assertNull(SentProposal::sole()->failure_reason);
    }

    private function bindSource(): void
    {
        $this->app->instance(ProposalSource::class, new class($this->proposal(...)) implements ProposalSource
        {
            public function __construct(private readonly Closure $make) {}

            public function toPublish(int $proposalId, int $version): ProposalToPublish
            {
                return ($this->make)($version);
            }
        });
    }

    private function duringFirstRequest(Closure $work): void
    {
        $isFirst = true;

        Http::fake(function () use (&$isFirst, $work) {
            if ($isFirst) {
                $isFirst = false;
                $work();
            }

            return Http::response($this->publishedAnswer());
        });
    }
}
