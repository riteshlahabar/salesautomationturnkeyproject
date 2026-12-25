<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Access\Seeders\SuperAdministratorRoleSeeder;
use Modules\Catalogue\Seeders\MinimumPriceSeeder;
use Modules\Solution\Seeders\PricingSettingSeeder;

/**
 * Safe to run again. No user is created here: see "php artisan admin:create-first".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdministratorRoleSeeder::class,
            MinimumPriceSeeder::class,
            PricingSettingSeeder::class,
        ]);
    }
}
