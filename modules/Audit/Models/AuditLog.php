<?php

namespace Modules\Audit\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\KeepsHistory;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Policies\AuditLogPolicy;

#[UsePolicy(AuditLogPolicy::class)]
class AuditLog extends Model
{
    use KeepsHistory;

    public const null UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'record_type',
        'record_id',
        'record_name',
        'old_values',
        'new_values',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
