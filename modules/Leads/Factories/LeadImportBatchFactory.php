<?php

namespace Modules\Leads\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Models\LeadImportBatch;

/**
 * @extends Factory<LeadImportBatch>
 */
class LeadImportBatchFactory extends Factory
{
    protected $model = LeadImportBatch::class;

    public function definition(): array
    {
        return [
            'file_name' => fake()->unique()->word().'.xlsx',
            'status' => ImportStatus::Completed,
        ];
    }
}
