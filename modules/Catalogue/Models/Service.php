<?php

namespace Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;
use Modules\Catalogue\Factories\ServiceFactory;
use Modules\Catalogue\Policies\ServicePolicy;

#[UseFactory(ServiceFactory::class)]
#[UsePolicy(ServicePolicy::class)]
class Service extends Model implements Auditable
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, RecordsAudit;

    protected $fillable = [
        'name',
        'description',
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
        return ['is_active' => 'boolean'];
    }
}
