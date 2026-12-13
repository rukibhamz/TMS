<?php

namespace Database\Factories;

use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
{
    protected $model = Period::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $starts = fake()->dateTimeBetween('-1 year', 'now');

        return [
            'name' => fake()->unique()->words(3, true),
            'type' => fake()->randomElement([Period::TYPE_QUARTER, Period::TYPE_YEAR]),
            'starts_on' => $starts,
            'ends_on' => fake()->dateTimeBetween($starts, '+3 months'),
            'status' => Period::STATUS_OPEN,
        ];
    }
}