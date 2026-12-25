<?php

namespace Modules\Leads\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Exceptions\RowNotInReview;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Services\BusinessAnnouncer;
use Modules\Leads\Services\BusinessWriteLock;
use Modules\Leads\Services\BusinessWriter;
use Modules\Leads\Services\ReviewDesk;

/**
 * A person decided that the row is a different business, so it is added.
 */
class AcceptReviewRow
{
    public function __construct(
        private readonly BusinessWriteLock $lock,
        private readonly ReviewDesk $desk,
        private readonly BusinessWriter $writer,
        private readonly BusinessAnnouncer $announcer,
    ) {}

    /**
     * @throws RowNotInReview
     * @throws ValidationException a business with the same mobile, website or email was added since; the row stays in review
     */
    public function handle(LeadImportRow $row): Business
    {
        $business = $this->lock->run(function () use ($row): Business {
            $current = $this->desk->open($row);
            $business = $this->writer->save((new Business)->forceFill([
                'source_upload_id' => $current->lead_import_batch_id,
                'source_row_number' => $current->row_number,
            ]), $current->data);
            $this->desk->close($current, ImportRowStatus::Added, $business->id);

            return $business;
        });

        $this->announcer->added($business->id);

        return $business;
    }
}
