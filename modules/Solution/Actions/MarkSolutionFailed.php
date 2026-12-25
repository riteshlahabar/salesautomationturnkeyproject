<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Str;
use Modules\Ai\Exceptions\AiException;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Exceptions\WrongPricingSettings;
use Modules\Solution\Models\Solution;
use Throwable;

class MarkSolutionFailed
{
    public function handle(int $solutionId, ?Throwable $exception): void
    {
        // Other errors can carry SQL or paths, so only our own messages are shown to people.
        $reason = $exception instanceof AiException || $exception instanceof WrongPricingSettings
            ? $exception->getMessage()
            : 'The solution stopped because of a technical error. See the application log.';

        Solution::query()->whereKey($solutionId)->where('status', SolutionStatus::Designing)->first()?->update([
            'status' => SolutionStatus::Failed,
            'status_reason' => Str::limit($reason, 500),
        ]);
    }
}
