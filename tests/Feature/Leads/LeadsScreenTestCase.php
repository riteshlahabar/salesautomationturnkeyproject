<?php

namespace Tests\Feature\Leads;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Modules\Audit\Models\AuditLog;
use Modules\Leads\Events\BusinessAdded;
use Tests\PanelTestCase;

abstract class LeadsScreenTestCase extends PanelTestCase
{
    protected const string CSV_HEADINGS = 'Business name,Mobile,City/Village,Email,Website';

    /** Without the listeners of other modules: research would open the website of each new business. */
    protected function setUp(): void
    {
        parent::setUp();

        Event::forget(BusinessAdded::class);
        Storage::fake('local');
    }

    /**
     * @return list<array{string, string|null, string|null}> action, type and name of the newest entries first
     */
    protected function audit(string $type): array
    {
        return AuditLog::query()->where('record_type', $type)->orderByDesc('id')->get()
            ->map(fn (AuditLog $entry): array => [$entry->action->value, $entry->record_name, $entry->user_name])
            ->all();
    }
}
