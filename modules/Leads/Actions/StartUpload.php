<?php

namespace Modules\Leads\Actions;

use Illuminate\Http\File;
use Illuminate\Support\Str;
use Modules\Access\Models\User;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Jobs\ReadUploadedBusinesses;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Support\BusinessInput;
use Modules\Leads\Support\UploadStore;
use Modules\Shared\Sheets\ImportFailed;
use Modules\Shared\Sheets\SheetFileCheck;
use Throwable;

/**
 * Keeps the file in a private place and puts it in the queue, because a big one takes a while.
 */
class StartUpload
{
    public function __construct(
        private readonly SheetFileCheck $check,
        private readonly MarkUploadFailed $markFailed,
    ) {}

    /**
     * @throws ImportFailed not a real CSV, XLSX or XLS file; nothing was kept
     */
    public function handle(User $user, string $sourcePath, string $fileName): LeadImportBatch
    {
        $format = $this->check->format($sourcePath, $fileName);
        $name = Str::uuid().'.'.$format->value;
        $path = UploadStore::FOLDER.'/'.$name;
        $batch = null;

        try {
            UploadStore::disk()->putFileAs(UploadStore::FOLDER, new File($sourcePath), $name);

            $batch = LeadImportBatch::query()->create([
                'file_name' => mb_substr(BusinessInput::text(basename($fileName)) ?? $format->label(), 0, 255),
                'uploaded_by' => $user->id,
                'status' => ImportStatus::Processing,
            ]);

            ReadUploadedBusinesses::dispatch($batch->id, $path)->afterCommit();
        } catch (Throwable $error) {
            UploadStore::disk()->delete($path);

            if ($batch !== null) {
                $this->markFailed->handle($batch->id, $error);
            }

            throw $error;
        }

        return $batch;
    }
}
