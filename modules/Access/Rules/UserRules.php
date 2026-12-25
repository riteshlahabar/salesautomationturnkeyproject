<?php

namespace Modules\Access\Rules;

use Illuminate\Validation\Rules\Password;
use Modules\Access\Models\User;
use Modules\Shared\Rules\UniqueText;

/**
 * One set of rules for the user form, the user import and the first administrator command.
 */
final class UserRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function for(User $actor, ?User $record): array
    {
        return [
            ...self::identity($record),
            'role_id' => ['bail', 'required', new AssignableRole($actor, $record)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function identity(?User $record = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'max:150', 'email:rfc', new UniqueText(User::class, 'email', $record)],
        ];
    }

    /**
     * Bcrypt reads only the first 72 bytes.
     *
     * @return list<mixed>
     */
    public static function password(): array
    {
        return ['string', 'max:72', Password::min(10)->letters()->numbers()];
    }
}
