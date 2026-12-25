<?php

namespace Modules\Research\Jobs;

use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Modules\Ai\Exceptions\AiException;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Research\Actions\MarkResearchFailed;
use Modules\Research\Actions\RunResearch;
use Throwable;

/** Needs a queue "retry_after" longer than its timeout: DB_QUEUE_RETRY_AFTER in .env. */
class ResearchBusiness implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $maxExceptions = 4;

    /** A worker that died counts as one of the exceptions, so a job can never go round for ever. */
    public bool $countCrashesAsExceptions = true;

    public int $uniqueFor = 86400;

    public function __construct(public readonly int $dossierId) {}

    public function uniqueId(): string
    {
        return (string) $this->dossierId;
    }

    /** @return list<int> Seconds to wait after each failed try */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    /** Only far away because a big upload can wait in the queue for days; maxExceptions limits the tries. */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addDays(30);
    }

    /** @return list<object> The same dossier is never worked on twice at the same time, so no step is paid twice */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->dossierId))->releaseAfter(120)->expireAfter($this->timeout + 60)];
    }

    public function handle(RunResearch $research): void
    {
        try {
            $research->handle($this->dossierId);
        } catch (AiUnavailable $exception) {
            throw $exception;
        } catch (AiException $exception) {
            // Trying again does not help: no key, limit reached, refused or not usable.
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(MarkResearchFailed::class)->handle($this->dossierId, $exception);
    }
}
