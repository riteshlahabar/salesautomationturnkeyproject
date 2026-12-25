<?php

namespace Modules\Access\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Actions\SaveRole;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Access\Rules\RoleRules;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\YesNo;

class RoleSheet extends SheetImport
{
    public function __construct(private readonly User $actor) {}

    public function title(): string
    {
        return 'Roles';
    }

    public function columns(): array
    {
        return ['name' => 'Name', 'menus' => 'Menus allowed', 'is_active' => 'Active'];
    }

    public function requiredColumns(): array
    {
        return ['name', 'menus'];
    }

    /**
     * @param  Role  $record
     */
    public function row(Model $record): array
    {
        return [
            'name' => $record->name,
            'menus' => implode(', ', $record->menuLabels()),
            'is_active' => YesNo::text($record->is_active),
        ];
    }

    public function model(): string
    {
        return Role::class;
    }

    public function keyColumn(): string
    {
        return 'name';
    }

    public function attributes(array $cells): array
    {
        $attributes = parent::attributes($cells);

        if ($attributes['menus'] !== null) {
            $attributes['menus'] = $this->menus($attributes['menus']);
        }

        return $attributes;
    }

    public function rules(?Model $existing): array
    {
        return RoleRules::for($this->actor, $existing);
    }

    public function save(?Model $existing, array $attributes): Model
    {
        return app(SaveRole::class)->handle($this->actor, $existing, $attributes);
    }

    /**
     * Unknown names are kept, so the rules can refuse them.
     *
     * @return list<string>
     */
    private function menus(string $text): array
    {
        $values = [];

        foreach (Menu::cases() as $menu) {
            $values[mb_strtolower($menu->label())] = $menu->value;
        }

        $names = array_filter(array_map(trim(...), explode(',', $text)), fn (string $name): bool => $name !== '');
        $menus = array_map(fn (string $name): string => $values[mb_strtolower($name)] ?? $name, $names);

        return [...Menu::clean($menus), ...array_values(array_diff($menus, $values))];
    }
}
