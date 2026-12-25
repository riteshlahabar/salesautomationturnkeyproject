<?php

namespace Modules\Access\Rules;

use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Shared\Rules\UniqueText;

/**
 * One set of rules for the role form and the role import.
 */
final class RoleRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function for(User $actor, ?Role $record): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100', new UniqueText(Role::class, 'name', $record)],
            'menus' => ['bail', 'required', 'array', new GrantableMenus($actor)],
            'is_active' => ['boolean'],
        ];
    }
}
