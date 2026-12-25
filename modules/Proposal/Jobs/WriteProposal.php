<?php

namespace Modules\Proposal\Jobs;

use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Modules\Ai\Exceptions\AiException;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Proposal\Actions\MarkWritingFailed;
use Modules\Proposal\Actions\WriteTexts;
use Throwable;

/** Works like the solution job. Its timeout must stay shorter than DB_QUEUE_RETRY_AFTER in .env. */
class WriteProposal implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $maxExceptions = 4;

    /** A worker that died counts as one of the exceptions, so a job can never go round for ever. */
    public bool $countCrashesAsExceptions = true;

    public int $uniqueFor = 86400;

    public function __construct(public readonly int $versionId) {}

    public function uniqueId(): string
    {
        return (string) $this->versionId;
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

    /** @return list<object> The same version is never written twice at the same time, so the AI is not paid twice */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->versionId))->releaseAfter(120)->expireAfter($this->timeout + 60)];
    }

    public function handle(WriteTexts $write): void
    {
        try {
            $write->handle($this->versionId);
        } catch (AiUnavailable $exception) {
            throw $exception;
        } catch (AiException $exception) {
            // Trying again does not help: no key, limit reached or refused.
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(MarkWritingFailed::class)->handle($this->versionId, $exception);
    }
}
