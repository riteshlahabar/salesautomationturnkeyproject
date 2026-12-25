<?php

namespace Modules\Access\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Modules\Access\Factories\UserFactory;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Policies\UserPolicy;
use Modules\Audit\Concerns\RecordsAudit;
use Modules\Audit\Contracts\Auditable;

/**
 * "role_id" is left out of $fillable: only the Access actions set it, after checking rights.
 */
#[UseFactory(UserFactory::class)]
#[UsePolicy(UserPolicy::class)]
class User extends Authenticatable implements Auditable, FilamentUser, HasMenus
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, RecordsAudit;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function canSignIn(): bool
    {
        return $this->is_active && $this->role->is_active;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->canSignIn();
    }

    public function canUseMenu(Menu $menu): bool
    {
        return $this->canSignIn() && $this->role->allows($menu);
    }

    public function auditName(): string
    {
        return "{$this->name} ({$this->email})";
    }

    public function auditValues(array $values): array
    {
        if (array_key_exists('role_id', $values)) {
            $values['role'] = Role::query()->find($values['role_id'])?->name;
            unset($values['role_id']);
        }

        return $values;
    }

    /**
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value): string => Str::lower(trim($value)));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
