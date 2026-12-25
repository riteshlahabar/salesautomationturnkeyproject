<?php

namespace Modules\Solution\Jobs;

use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Modules\Ai\Exceptions\AiException;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Solution\Actions\MarkSolutionFailed;
use Modules\Solution\Actions\RunSolution;
use Modules\Solution\Exceptions\WrongPricingSettings;
use Throwable;

/** Works like the research job. Its timeout must stay shorter than DB_QUEUE_RETRY_AFTER in .env. */
class BuildSolution implements ShouldBeUnique, ShouldQueue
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

    /** Only far away because the queue can be long; maxExceptions limits the tries. */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addDays(30);
    }

    /** @return list<object> The same solution is never worked on twice at the same time, so the AI is not paid twice */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->solutionId))->releaseAfter(120)->expireAfter($this->timeout + 60)];
    }

    public function handle(RunSolution $run): void
    {
        try {
            $run->handle($this->solutionId);
        } catch (AiUnavailable $exception) {
            throw $exception;
        } catch (AiException|WrongPricingSettings $exception) {
            // Trying again does not help: a person has to change something first.
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(MarkSolutionFailed::class)->handle($this->solutionId, $exception);
    }
}
