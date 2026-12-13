<?php

namespace Database\Factories;

use App\Models\Dashboard;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dashboard>
 */
class DashboardFactory extends Factory
{
    protected $model = Dashboard::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => fake()->words(3, true).' dashboard',
            'layout' => null,
            'type' => Dashboard::TYPE_OPERATIONAL,
            'owner_user_id' => null,
        ];
    }

    public function chart(): static
    {
        return $this->state(fn (): array => [
            'type' => Dashboard::TYPE_CHART,
            'department_id' => null,
        ]);
    }
}