<?php

namespace Modules\Access\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Actions\SaveUser;
use Modules\Access\Models\User;
use Modules\Access\Repositories\RoleRepository;
use Modules\Access\Rules\UserRules;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\YesNo;

/**
 * There is no password column, in or out.
 */
class UserSheet extends SheetImport
{
    public function __construct(private readonly User $actor) {}

    public function title(): string
    {
        return 'Users';
    }

    public function columns(): array
    {
        return ['name' => 'Name', 'email' => 'Email', 'role_id' => 'Role', 'is_active' => 'Active'];
    }

    public function requiredColumns(): array
    {
        return ['name', 'email', 'role_id'];
    }

    public function relations(): array
    {
        return ['role'];
    }

    /**
     * @param  User  $record
     */
    public function row(Model $record): array
    {
        return [
            'name' => $record->name,
            'email' => $record->email,
            'role_id' => $record->role->name,
            'is_active' => YesNo::text($record->is_active),
        ];
    }

    public function model(): string
    {
        return User::class;
    }

    public function keyColumn(): string
    {
        return 'email';
    }

    public function attributes(array $cells): array
    {
        $attributes = parent::attributes($cells);

        if ($attributes['email'] !== null) {
            $attributes['email'] = mb_strtolower($attributes['email']);
        }

        if ($attributes['role_id'] !== null) {
            $attributes['role_id'] = app(RoleRepository::class)->findByName($attributes['role_id'])?->getKey() ?? 'unknown';
        }

        return $attributes;
    }

    public function rules(?Model $existing): array
    {
        return UserRules::for($this->actor, $existing);
    }

    public function save(?Model $existing, array $attributes): Model
    {
        return app(SaveUser::class)->handle($this->actor, $existing, $attributes);
    }

    public function note(): string
    {
        return 'New users cannot sign in until you open Edit and set their password.';
    }
}
