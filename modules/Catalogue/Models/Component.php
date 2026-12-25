<?php

namespace Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Factories\ComponentFactory;
use Modules\Catalogue\Policies\ComponentPolicy;

#[UseFactory(ComponentFactory::class)]
#[UsePolicy(ComponentPolicy::class)]
class Component extends Model implements Auditable
{
    /** @use HasFactory<ComponentFactory> */
    use HasFactory, RecordsAudit;

    protected $fillable = [
        'name',
        'readiness',
        'capabilities',
        'limitations',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    public function auditName(): string
    {
        return $this->name;
    }

    protected function casts(): array
    {
        return [
            'readiness' => Readiness::class,
            'is_active' => 'boolean',
        ];
    }
}
