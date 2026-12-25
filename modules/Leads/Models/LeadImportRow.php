<?php

namespace Modules\Leads\Models;

use Database\Factories\Leads\LeadImportRowFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Leads\Enums\ImportRowStatus;

#[UseFactory(LeadImportRowFactory::class)]
class LeadImportRow extends Model
{
    /** @use HasFactory<LeadImportRowFactory> */
    use HasFactory;

    protected $fillable = ['lead_import_batch_id', 'row_number', 'status', 'data', 'reasons', 'matched_business_id'];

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

    protected function casts(): array
    {
        return [
            'status' => ImportRowStatus::class,
            'data' => 'array',
            'reasons' => 'array',
        ];
    }
}
