<?php

namespace Database\Factories;

use App\Models\SavedChart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedChart>
 */
class SavedChartFactory extends Factory
{
    protected $model = SavedChart::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'title' => fake()->sentence(4),
            'definition' => [
                'measure' => 'tasks_by_status',
                'grouping' => 'status',
                'filters' => [],
                'chart_type' => 'bar',
            ],
            'dashboard_id' => null,
        ];
    }
}