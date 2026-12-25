<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Factories\BusinessFactory;
use Modules\Leads\Matching\MatchKeys;
use Modules\Leads\Observers\BusinessObserver;
use Modules\Leads\Policies\BusinessPolicy;
use Modules\Leads\Support\BusinessCode;

#[ObservedBy(BusinessObserver::class)]
#[UseFactory(BusinessFactory::class)]
#[UsePolicy(BusinessPolicy::class)]
class Business extends Model implements Auditable
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory, RecordsAudit;

    private const array SOURCE_COLUMNS = ['source_upload_id', 'source_row_number'];

    protected $fillable = [
        'business_name',
        'contact_person',
        'mobile',
        'email',
        'website',
        'business_type',
        'address',
        'area_locality',
        'city_village',
        'landmark',
        'district',
        'state',
        'pincode',
        'is_active',
    ];

    /** "status" is not fillable: only ReportBusinessStep changes it. */
    protected $attributes = ['is_active' => true, 'status' => BusinessStatus::Added->value];

    /**
     * The upload that added this business; null for one added by hand or before this was kept.
     *
     * @return BelongsTo<LeadImportBatch, $this>
     */
    public function sourceUpload(): BelongsTo
    {
        return $this->belongsTo(LeadImportBatch::class, 'source_upload_id');
    }

    /**
     * Uploaded rows that were found, or marked by a person, to be this business.
     *
     * @return HasMany<LeadImportRow, $this>
     */
    public function duplicateRows(): HasMany
    {
        return $this->hasMany(LeadImportRow::class, 'matched_business_id')->where('status', ImportRowStatus::Duplicate);
    }

    public function auditName(): string
    {
        return (string) $this->business_name;
    }

    /** The match columns are worked out from the fields, and the source is shown with the business. */
    public function auditValues(array $values): array
    {
        return Arr::except($values, [...MatchKeys::COLUMNS, ...self::SOURCE_COLUMNS]);
    }

    /**
     * The business ID that people see.
     *
     * @return Attribute<string|null, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->id === null ? null : BusinessCode::from($this->id));
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status' => BusinessStatus::class,
        ];
    }
}
