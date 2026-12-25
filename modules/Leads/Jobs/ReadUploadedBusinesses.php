<?php

namespace Modules\Leads\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Leads\Actions\MarkUploadFailed;
use Modules\Leads\Actions\ReadUpload;
use Modules\Leads\Support\UploadStore;
use Throwable;

/**
 * Runs once. When a worker dies, the queue hands the job out again after "retry_after"
 * (DB_QUEUE_RETRY_AFTER); it is then refused and failed() closes the upload.
 */
class ReadUploadedBusinesses implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly int $batchId,
        public readonly string $path,
    ) {}

    public function handle(ReadUpload $upload): void
    {
        $upload->handle($this->batchId, $this->path);
    }

    public function failed(?Throwable $error): void
    {
        UploadStore::disk()->delete($this->path);

        app(MarkUploadFailed::class)->handle($this->batchId, $error);
    }
}
