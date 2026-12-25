<?php

namespace Modules\Access\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Access\Factories\RoleFactory;
use Modules\Access\Menus\Menu;
use Modules\Access\Policies\RolePolicy;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;

/**
 * "is_super" is left out of $fillable: only EnsureSuperAdministratorRole sets it.
 */
#[UseFactory(RoleFactory::class)]
#[UsePolicy(RolePolicy::class)]
class Role extends Model implements Auditable
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory, RecordsAudit;

    public const string SUPER_ADMINISTRATOR = 'Super Administrator';

    protected $fillable = [
        'name',
        'menus',
        'is_active',
    ];

    protected $attributes = [
        'menus' => '[]',
        'is_super' => false,
        'is_active' => true,
    ];

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function allows(Menu $menu): bool
    {
        return $this->is_super || in_array($menu->value, $this->menus, true);
    }

    /**
     * @return list<string>
     */
    public function menuLabels(): array
    {
        return $this->is_super
            ? ['All']
            : array_map(fn (string $menu): string => Menu::from($menu)->label(), Menu::clean($this->menus));
    }

    public function auditName(): string
    {
        return $this->name;
    }

    protected function casts(): array
    {
        return [
            'menus' => 'array',
            'is_super' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
