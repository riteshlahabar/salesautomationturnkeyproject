<?php

namespace Modules\Access\Seeders;

use Illuminate\Database\Seeder;
use Modules\Access\Actions\EnsureSuperAdministratorRole;

class SuperAdministratorRoleSeeder extends Seeder
{
    public function run(EnsureSuperAdministratorRole $ensureRole): void
    {
        $ensureRole->handle();
    }
}
