<?php

namespace Database\Factories;

use App\Models\OutputTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OutputTarget>
 */
class OutputTargetFactory extends Factory
{
    protected $model = OutputTarget::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => 'staff',
            'day_of_week' => fake()->numberBetween(1, 5),
            'metric_key' => fake()->unique()->slug(),
            'target' => fake()->randomFloat(2, 1, 50),
        ];
    }
}