<?php

namespace Modules\Access\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Access\Support\Privileges;

class GrantableMenus implements ValidationRule
{
    public function __construct(private readonly User $actor) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $menus = is_array($value) ? $value : [];

        if (array_filter($menus, fn (mixed $menu): bool => ! is_string($menu) || Menu::tryFrom($menu) === null) !== []) {
            $fail('Choose menus from this list: '.implode(', ', array_map(fn (Menu $menu): string => $menu->label(), Menu::cases())).'.');
        } elseif (! app(Privileges::class)->coversMenus($this->actor, $menus)) {
            $fail('You can only allow menus that you can use yourself.');
        }
    }
}
