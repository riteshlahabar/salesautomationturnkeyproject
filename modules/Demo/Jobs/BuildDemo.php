<?php

namespace Modules\Demo\Jobs;

use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Modules\Ai\Exceptions\AiException;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Demo\Actions\MarkDemoFailed;
use Modules\Demo\Actions\RunDemo;
use Modules\Demo\Exceptions\UnusableSpec;
use Throwable;

/** Needs a queue "retry_after" longer than its timeout: DB_QUEUE_RETRY_AFTER in .env. */
class BuildDemo implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $maxExceptions = 4;

    /** A worker that died counts as one of the exceptions, so a job can never go round for ever. */
    public bool $countCrashesAsExceptions = true;

    public int $uniqueFor = 86400;

    public function __construct(public readonly int $solutionId) {}

    public function uniqueId(): string
    {
        return (string) $this->solutionId;
    }

    /** @return list<int> Seconds to wait after each failed try */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    /** Only far away because a long queue can take days; maxExceptions limits the tries. */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addDays(30);
    }

    /** @return list<object> The same demo is never worked on twice at the same time, so nothing is paid twice */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->solutionId))->releaseAfter(120)->expireAfter($this->timeout + 60)];
    }

    public function handle(RunDemo $demo): void
    {
        try {
            $demo->handle($this->solutionId);
        } catch (AiUnavailable $exception) {
            throw $exception;
        } catch (AiException|UnusableSpec $exception) {
            // Trying again does not help: no key, limit reached, refused, not usable or nothing to show.
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(MarkDemoFailed::class)->handle($this->solutionId, $exception);
    }
}
