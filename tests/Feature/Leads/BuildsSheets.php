<?php

namespace Tests\Feature\Leads;

use Modules\Leads\Actions\ImportBusinesses;
use Modules\Leads\Models\LeadImportBatch;

trait BuildsSheets
{
    private const array HEADINGS = ['Business name', 'Mobile', 'City/Village', 'Email', 'Website'];

    /**
     * @param  list<list<mixed>>  $rows  name, mobile, city, email, website
     */
    private function import(array $rows, string $fileName = 'leads.xlsx'): LeadImportBatch
    {
        return app(ImportBusinesses::class)->handle([self::HEADINGS, ...$rows], $fileName);
    }

    /**
     * @return list<int> added, duplicate, review, invalid
     */
    private function counts(LeadImportBatch $batch): array
    {
        $batch->refresh();

        $this->assertSame(
            $batch->total_count,
            $batch->added_count + $batch->duplicate_count + $batch->review_count + $batch->invalid_count,
        );

        return [$batch->added_count, $batch->duplicate_count, $batch->review_count, $batch->invalid_count];
    }
}
