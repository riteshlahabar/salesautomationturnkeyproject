<?php

namespace Modules\Leads\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Support\BusinessInput;

/**
 * @extends Factory<LeadImportRow>
 */
class LeadImportRowFactory extends Factory
{
    protected $model = LeadImportRow::class;

    public function definition(): array
    {
        return [
            'lead_import_batch_id' => LeadImportBatch::factory(),
            'row_number' => fake()->unique()->numberBetween(2, 9999),
            'status' => ImportRowStatus::Review,
            'data' => BusinessInput::clean([
                'business_name' => fake()->company(),
                'mobile' => fake()->unique()->numerify('8#########'),
                'city_village' => fake()->city(),
            ]),
            'reasons' => ['business_name' => 'Similar name in the same city.'],
        ];
    }
}
