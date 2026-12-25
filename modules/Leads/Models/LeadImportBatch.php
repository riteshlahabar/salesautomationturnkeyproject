<?php

namespace Modules\Leads\Models;

use Database\Factories\Leads\LeadImportBatchFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Leads\Enums\ImportStatus;

#[UseFactory(LeadImportBatchFactory::class)]
class LeadImportBatch extends Model
{
    /** @use HasFactory<LeadImportBatchFactory> */
    use HasFactory;

    protected $fillable = ['file_name', 'uploaded_by', 'status'];

    /**
     * @return HasMany<LeadImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(LeadImportRow::class);
    }

    protected function casts(): array
    {
        return ['status' => ImportStatus::class];
    }
}
