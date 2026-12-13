<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\ReadinessTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadinessTarget>
 */
class ReadinessTargetFactory extends Factory
{
    protected $model = ReadinessTarget::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'days_to_go_max' => 60,
            'target' => '85.00',
        ];
    }
}
