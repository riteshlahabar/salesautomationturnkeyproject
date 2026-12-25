<?php

namespace Modules\Leads\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Audit\Contracts\TechnicalRecords;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Support\UploadStore;

/** Files that a crash left behind. */
class OldUploadFiles implements TechnicalRecords
{
    public function name(): string
    {
        return 'upload_files';
    }

    public function countBefore(CarbonInterface $time): int
    {
        return $this->before($time)->count();
    }

    public function deleteBefore(CarbonInterface $time, int $limit): int
    {
        return $this->before($time)->take($limit)->filter(fn (string $path): bool => UploadStore::disk()->delete($path))->count();
    }

    /**
     * Nothing while an upload still waits: only the queue knows which file belongs to it.
     *
     * @return Collection<int, string>
     */
    private function before(CarbonInterface $time): Collection
    {
        if (LeadImportBatch::query()->where('status', ImportStatus::Processing)->exists()) {
            return collect();
        }

        return collect(UploadStore::disk()->files(UploadStore::FOLDER))
            ->filter(fn (string $path): bool => UploadStore::disk()->lastModified($path) < $time->getTimestamp())
            ->values();
    }
}
