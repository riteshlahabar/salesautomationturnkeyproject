<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Str;
use Modules\Ai\Exceptions\AiException;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Throwable;

class MarkWritingFailed
{
    public function handle(int $versionId, ?Throwable $exception): void
    {
        // Other errors can carry SQL or paths, so only our own messages are shown to people.
        $reason = $exception instanceof AiException
            ? $exception->getMessage()
            : 'Writing the proposal stopped because of a technical error. See the application log.';

        ProposalVersion::query()->whereKey($versionId)->where('status', VersionStatus::Writing)->first()?->update([
            'status' => VersionStatus::Failed,
            'failure_reason' => Str::limit($reason, 490),
        ]);
    }
}
