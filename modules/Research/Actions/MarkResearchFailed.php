<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Str;
use Modules\Ai\Exceptions\AiException;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchDossier;
use Throwable;

class MarkResearchFailed
{
    public function handle(int $dossierId, ?Throwable $exception): void
    {
        // Other errors can carry SQL or paths, so only our own AI messages are shown to people.
        $reason = $exception instanceof AiException
            ? $exception->getMessage()
            : 'The research stopped because of a technical error. See the application log.';

        ResearchDossier::query()->whereKey($dossierId)->whereNull('completed_at')->first()?->update([
            'status' => DossierStatus::Failed,
            'failure_reason' => Str::limit($reason, 250),
        ]);
    }
}
