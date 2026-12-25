<?php

namespace Modules\Leads\Actions;

use Illuminate\Contracts\Config\Repository;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Services\UploadAudit;
use Modules\Leads\Support\UploadStore;
use Modules\Shared\Sheets\ImportFailed;
use Modules\Shared\Sheets\SheetReader;

/**
 * Imports one waiting file. The file is deleted afterwards, whatever happens.
 */
class ReadUpload
{
    public function __construct(
        private readonly SheetReader $reader,
        private readonly ImportBusinesses $import,
        private readonly MarkUploadFailed $markFailed,
        private readonly UploadAudit $audit,
        private readonly Repository $config,
    ) {}

    public function handle(int $batchId, string $path): void
    {
        try {
            $batch = LeadImportBatch::query()->find($batchId);

            if ($batch?->status === ImportStatus::Processing) {
                $this->read($batch, $path);
            }
        } finally {
            UploadStore::disk()->delete($path);
        }
    }

    private function read(LeadImportBatch $batch, string $path): void
    {
        try {
            $rows = $this->reader->read(
                UploadStore::disk()->path($path),
                $path,
                $this->config->get('leads.max_upload_rows'),
            );

            $this->audit->record($this->import->into($batch, $rows));
        } catch (ImportFailed|UnusableSheet $refused) {
            $this->markFailed->handle($batch->id, $refused);
        }
    }
}
