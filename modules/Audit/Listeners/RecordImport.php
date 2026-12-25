<?php

namespace Modules\Audit\Listeners;

use Illuminate\Support\Str;
use Modules\Audit\Services\AuditRecorder;
use Modules\Shared\Events\SheetImported;

class RecordImport
{
    public function __construct(private readonly AuditRecorder $recorder) {}

    public function handle(SheetImported $event): void
    {
        $this->recorder->import($event->title, [
            'file' => Str::limit(mb_scrub($event->fileName, 'UTF-8'), 200),
            'added' => $event->result->created,
            'updated' => $event->result->updated,
            'unchanged' => $event->result->unchanged,
        ]);
    }
}
