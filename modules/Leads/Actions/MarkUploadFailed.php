<?php

namespace Modules\Leads\Actions;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\DB;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Services\UploadAudit;
use Modules\Shared\Sheets\ImportFailed;
use Modules\Shared\Sheets\SheetLimits;
use Throwable;

class MarkUploadFailed
{
    private const string TRY_AGAIN = 'Businesses added before that are kept. Upload the same file again: they are then found as duplicates.';

    public function __construct(private readonly UploadAudit $audit) {}

    /** Does nothing for an upload that finished, or that already has its reason. */
    public function handle(int $batchId, ?Throwable $error): void
    {
        DB::transaction(function () use ($batchId, $error): void {
            $batch = LeadImportBatch::query()->lockForUpdate()->find($batchId);

            if ($batch === null || $batch->status === ImportStatus::Completed || $batch->failure_reason !== null) {
                return;
            }

            $batch->update(['status' => ImportStatus::Failed, 'failure_reason' => $this->reason($error)]);
            $this->audit->record($batch);
        });
    }

    /** Other errors can carry SQL or paths, so only messages written for people are shown. */
    private function reason(?Throwable $error): string
    {
        return match (true) {
            $error instanceof ImportFailed => $this->lines($error->errors),
            $error instanceof UnusableSheet => $this->lines($error->problems),
            $error instanceof LockTimeoutException => 'Another upload was busy for too long. '.self::TRY_AGAIN,
            default => 'The upload stopped because of a technical error, see the application log. '.self::TRY_AGAIN,
        };
    }

    /**
     * @param  non-empty-list<string>  $messages
     */
    private function lines(array $messages): string
    {
        $hidden = count($messages) - SheetLimits::MAX_ERRORS_SHOWN;
        $shown = array_slice($messages, 0, SheetLimits::MAX_ERRORS_SHOWN);

        return implode("\n", $hidden > 0 ? [...$shown, "And {$hidden} more."] : $shown);
    }
}
