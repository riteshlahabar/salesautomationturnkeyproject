<?php

namespace Modules\Leads\Services;

use Modules\Audit\Services\AuditRecorder;
use Modules\Leads\Models\LeadImportBatch;

/**
 * One line in the audit log for each upload, because its rows are saved without model events.
 */
class UploadAudit
{
    public function __construct(private readonly AuditRecorder $recorder) {}

    public function record(LeadImportBatch $batch): void
    {
        $this->recorder->import('Businesses', [
            'file' => $batch->file_name,
            'result' => $batch->status,
            'rows' => $batch->total_count,
            'added' => $batch->added_count,
            'duplicate' => $batch->duplicate_count,
            'to_review' => $batch->review_count,
            'wrong' => $batch->invalid_count,
        ], $batch->uploader);
    }
}
