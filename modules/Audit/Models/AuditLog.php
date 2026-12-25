<?php

namespace Modules\Audit\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Policies\AuditLogPolicy;

#[UseEloquentBuilder(AppendOnlyBuilder::class)]
#[UsePolicy(AuditLogPolicy::class)]
class AuditLog extends Model
{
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

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('The audit log can only be added to.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
