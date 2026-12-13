<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    protected $model = Goal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => Goal::LEVEL_INDIVIDUAL,
            'parent_goal_id' => null,
            'period_id' => Period::factory(),
            'department_id' => null,
            'owner_user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'target_value' => fake()->randomFloat(2, 10, 100),
            'unit' => 'units',
            'current_value' => 0,
            'weight' => 1,
            'status' => Goal::STATUS_ACTIVE,
            'progress_override' => null,
            'progress_override_reason' => null,
        ];
    }
}