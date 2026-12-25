<?php

namespace Modules\Access\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Access\Models\User;
use Modules\Access\Repositories\RoleRepository;

class AssignableRole implements ValidationRule
{
    public function __construct(
        private readonly User $actor,
        private readonly ?User $record,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $roles = app(RoleRepository::class)->assignableBy($this->actor, $this->record?->role_id);

        if (! (is_int($value) || (is_string($value) && ctype_digit($value))) || ! $roles->contains((int) $value)) {
            $fail('Choose an active role that you are allowed to give.');
        }
    }
}
