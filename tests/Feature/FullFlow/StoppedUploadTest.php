<?php

namespace Tests\Feature\FullFlow;

use Error;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Services\BusinessAnnouncer;

class StoppedUploadTest extends FullFlowTestCase
{
    public function test_businesses_saved_before_the_upload_stopped_are_still_researched(): void
    {
        $this->app->instance(BusinessAnnouncer::class, new class extends BusinessAnnouncer
        {
            private bool $stopped = false;

            public function added(int ...$businessIds): void
            {
                if (! $this->stopped) {
                    $this->stopped = true;

                    throw new Error('The worker stopped here.');
                }

                parent::added(...$businessIds);
            }
        });

        $this->upload([$this->dairy('Small Dairy'), $this->dairy('Small Farm', '9000000002', 'farm.example')]);
        $this->work();

        $this->assertSame(ImportStatus::Failed, LeadImportBatch::query()->sole()->status);
        $this->assertSame([BusinessStatus::NotQualified, BusinessStatus::NotQualified], Business::query()->pluck('status')->all());
        $this->assertCount(2, array_keys($this->claude->asked, 'research'));
    }
}
