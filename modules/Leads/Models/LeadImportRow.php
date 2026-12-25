<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Factories\LeadImportRowFactory;
use Modules\Leads\Policies\LeadImportRowPolicy;

/**
 * An upload writes its rows without model events, so the audit log only gets the review decisions.
 */
#[UseFactory(LeadImportRowFactory::class)]
#[UsePolicy(LeadImportRowPolicy::class)]
class LeadImportRow extends Model implements Auditable
{
    /** @use HasFactory<LeadImportRowFactory> */
    use HasFactory, RecordsAudit;

    protected $fillable = ['lead_import_batch_id', 'row_number', 'status', 'data', 'reasons', 'matched_business_id', 'matched_row_number'];

    /**
     * @return BelongsTo<LeadImportBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(LeadImportBatch::class, 'lead_import_batch_id');
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function matchedBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'matched_business_id');
    }

    public function auditType(): string
    {
        return 'Uploaded row';
    }

    public function auditName(): string
    {
        return "Row {$this->row_number} of {$this->batch->file_name}: ".($this->data['business_name'] ?? '');
    }

    protected function casts(): array
    {
        return [
            'status' => ImportRowStatus::class,
            'data' => 'array',
            'reasons' => 'array',
        ];
    }
}
