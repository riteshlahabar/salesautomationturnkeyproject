<?php

namespace Modules\Solution\Seeders;

use Illuminate\Database\Seeder;
use Modules\Solution\Repositories\PricingSettingRepository;

/** Adds the cost settings that are missing. A value that exists is never changed. */
class PricingSettingSeeder extends Seeder
{
    public function run(PricingSettingRepository $settings): void
    {
        $settings->addMissing();
    }
}
