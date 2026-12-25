<?php

namespace Tests\Feature\Catalogue;

use Modules\Access\Models\Role;
use Modules\Catalogue\Models\MinimumPrice;
use Tests\PanelTestCase;

class SeederTest extends PanelTestCase
{
    public function test_it_adds_the_role_and_seven_prices_but_no_user(): void
    {
        $this->seed();

        $this->assertTrue(Role::query()->sole()->is_super);
        $this->assertDatabaseEmpty('users');
        $this->assertEquals([
            'Website' => 2_500_000,
            'E-commerce website' => 5_000_000,
            'Android + backend' => 8_000_000,
            'Android + iOS + backend' => 15_000_000,
            'Android + web + iOS + backend' => 25_000_000,
            'CRM / ERP' => 20_000_000,
            'Business automation / bespoke platform' => 40_000_000,
        ], MinimumPrice::query()->pluck('minimum_price_paise', 'solution')->all());
    }

    public function test_running_it_again_keeps_edited_prices(): void
    {
        $this->seed();
        MinimumPrice::query()->where('solution', 'Website')->sole()->update(['minimum_price_paise' => 3_000_000, 'is_active' => false]);

        $this->seed();

        $this->assertDatabaseCount('minimum_prices', 7);
        $this->assertDatabaseCount('roles', 1);
        $this->assertDatabaseHas('minimum_prices', ['solution' => 'Website', 'minimum_price_paise' => 3_000_000, 'is_active' => false]);
    }
}
