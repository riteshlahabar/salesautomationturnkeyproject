<?php

namespace Modules\Leads\Actions;

use Generator;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Modules\Leads\Data\ImportedRow;
use Modules\Leads\Data\ImportProgress;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Services\BusinessAnnouncer;
use Modules\Leads\Services\BusinessWriteLock;
use Modules\Leads\Services\PartImporter;
use Modules\Leads\Services\SheetRows;
use Throwable;

/**
 * Each part of the file is saved on its own. If a later part fails, the earlier ones
 * stay and the same file can be uploaded again: they are then found as duplicates.
 */
class ImportBusinesses
{
    private const int PART_SIZE = 500;

    public function __construct(
        private readonly SheetRows $sheet,
        private readonly PartImporter $parts,
        private readonly BusinessWriteLock $lock,
        private readonly BusinessAnnouncer $announcer,
    ) {}

    /**
     * @param  iterable<int, array<int|string, mixed>>  $rows  the headings first, then one row for each business
     *
     * @throws UnusableSheet nothing was saved; its `problems` are for the user
     * @throws LockTimeoutException another upload kept the list busy for too long
     */
    public function handle(iterable $rows, string $fileName, ?int $uploadedBy = null): LeadImportBatch
    {
        $checked = $this->check($rows);

        return $this->run(LeadImportBatch::query()->create([
            'file_name' => mb_substr(basename($fileName), 0, 255),
            'uploaded_by' => $uploadedBy,
            'status' => ImportStatus::Processing,
        ]), $checked);
    }

    /**
     * The same for an upload that was made earlier and now runs in the queue.
     *
     * @param  iterable<int, array<int|string, mixed>>  $rows
     *
     * @throws UnusableSheet
     * @throws LockTimeoutException
     */
    public function into(LeadImportBatch $batch, iterable $rows): LeadImportBatch
    {
        return $this->run($batch, $this->check($rows));
    }

    /**
     * @param  iterable<int, array<int|string, mixed>>  $rows
     * @return Generator<int, ImportedRow>
     */
    private function check(iterable $rows): Generator
    {
        $checked = $this->sheet->read($rows);

        if (! $checked->valid()) {
            throw new UnusableSheet(['The file has no businesses below the headings.']);
        }

        return $checked;
    }

    /**
     * @param  Generator<int, ImportedRow>  $checked
     */
    private function run(LeadImportBatch $batch, Generator $checked): LeadImportBatch
    {
        try {
            $this->importAll($batch, $checked);
        } catch (Throwable $error) {
            rescue(fn () => $batch->update(['status' => ImportStatus::Failed]));

            throw $error;
        }

        $batch->update(['status' => ImportStatus::Completed]);

        return $batch->refresh();
    }

    /**
     * @param  Generator<int, ImportedRow>  $rows
     */
    private function importAll(LeadImportBatch $batch, Generator $rows): void
    {
        $progress = new ImportProgress;

        while ($rows->valid()) {
            $part = [];

            while ($rows->valid() && count($part) < self::PART_SIZE) {
                $part[] = $rows->current();
                $rows->next();
            }

            $result = $this->lock->run(fn () => $this->parts->import($batch, $part, $progress));

            $progress->remember($result);
            $this->announcer->added(...array_keys($result->addedRows));
        }
    }
}
