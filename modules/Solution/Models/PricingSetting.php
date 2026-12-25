<?php

namespace Modules\Solution\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\PricingUnit;

class PricingSetting extends Model implements Auditable
{
    use RecordsAudit;

    protected $fillable = ['key', 'value'];

    public function auditName(): string
    {
        return $this->key->label();
    }

    /** Gives an amount a name that the audit log shows in rupees. */
    public function auditValues(array $values): array
    {
        if ($this->key->unit() === PricingUnit::Paise && array_key_exists('value', $values)) {
            $values['value_paise'] = $values['value'];
            unset($values['value']);
        }

        return $values;
    }

    protected function casts(): array
    {
        return ['key' => PricingKey::class, 'value' => 'integer'];
    }
}
