<?php

namespace Modules\IntentScore\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\IntentScore\Actions\MarkSendingFailed;
use Modules\IntentScore\Contracts\ProposalSource;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Exceptions\VersionOutdated;
use Modules\IntentScore\Services\ProposalPublisher;
use Throwable;

/** Sends one version of a proposal. The link, or the reason it failed, is saved with the SentProposal. */
class SendProposal implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 300;

    public int $uniqueFor = 86400;

    public function __construct(public readonly int $proposalId, public readonly int $version) {}

    /** With the version: a newer version must not be dropped because the old one still waits. */
    public function uniqueId(): string
    {
        return "{$this->proposalId}-{$this->version}";
    }

    /** @return list<int> Seconds to wait after each failed try */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(ProposalSource $source, ProposalPublisher $publisher): void
    {
        try {
            $publisher->publish($source->toPublish($this->proposalId, $this->version));
        } catch (VersionOutdated) {
            // The client already has a newer version, so there is nothing left to do.
        } catch (PortalUnavailable|PortalInvalidAnswer $exception) {
            throw $exception;
        } catch (PortalException $exception) {
            // Trying again does not help: wrong settings, wrong proposal or deleted in the portal.
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(MarkSendingFailed::class)->handle($this->proposalId, $this->version, $exception);
    }
}
