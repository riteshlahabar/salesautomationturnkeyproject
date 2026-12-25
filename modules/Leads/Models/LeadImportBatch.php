<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Access\Models\User;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Factories\LeadImportBatchFactory;
use Modules\Leads\Policies\LeadImportBatchPolicy;

#[UseFactory(LeadImportBatchFactory::class)]
#[UsePolicy(LeadImportBatchPolicy::class)]
class LeadImportBatch extends Model
{
    /** @use HasFactory<LeadImportBatchFactory> */
    use HasFactory;

    protected $fillable = ['file_name', 'uploaded_by', 'status', 'failure_reason'];

    /**
     * @return HasMany<LeadImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(LeadImportRow::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    protected function casts(): array
    {
        return ['status' => ImportStatus::class];
    }
}
