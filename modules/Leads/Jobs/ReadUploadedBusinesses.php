<?php

namespace Modules\Leads\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Leads\Actions\MarkUploadFailed;
use Modules\Leads\Actions\ReadUpload;
use Modules\Leads\Repositories\BusinessRepository;
use Modules\Leads\Services\BusinessAnnouncer;
use Modules\Leads\Support\UploadStore;
use Throwable;

/**
 * Runs once. When a worker dies, the queue hands the job out again after "retry_after"
 * (DB_QUEUE_RETRY_AFTER); it is then refused and failed() closes the upload.
 */
class ReadUploadedBusinesses implements ShouldQueue
{
    use Queueable;

    /** A queue of its own, so an upload does not wait behind long research. The worker needs --queue=uploads,default. */
    public const string QUEUE = 'uploads';

    public int $tries = 1;

    public int $timeout = 900;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly int $batchId,
        public readonly string $path,
    ) {
        $this->onQueue(self::QUEUE);
    }

    public function handle(ReadUpload $upload): void
    {
        $upload->handle($this->batchId, $this->path);
    }

    public function failed(?Throwable $error): void
    {
        UploadStore::disk()->delete($this->path);

        app(MarkUploadFailed::class)->handle($this->batchId, $error);

        // The worker can die after saving a part and before telling about it. Telling twice does no harm.
        app(BusinessAnnouncer::class)->added(...app(BusinessRepository::class)->idsFromUpload($this->batchId));
    }
}
