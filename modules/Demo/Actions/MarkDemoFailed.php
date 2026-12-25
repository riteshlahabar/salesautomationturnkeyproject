<?php

namespace Modules\Demo\Actions;

use Illuminate\Support\Str;
use Modules\Ai\Exceptions\AiException;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Exceptions\UnusableSpec;
use Modules\Demo\Models\Demo;
use Throwable;

class MarkDemoFailed
{
    public function handle(int $solutionId, ?Throwable $exception): void
    {
        // Other errors can carry SQL or paths, so only our own messages are shown to people.
        $reason = $exception instanceof AiException || $exception instanceof UnusableSpec
            ? $exception->getMessage()
            : 'The demo stopped because of a technical error. See the application log.';

        Demo::query()->where('solution_id', $solutionId)->where('status', DemoStatus::Running)->first()?->update([
            'status' => DemoStatus::Failed,
            'failure_reason' => Str::limit($reason, 250),
        ]);
    }
}
