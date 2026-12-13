<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $due = fake()->dateTimeBetween('+1 week', '+1 month');

        return [
            'goal_id' => Goal::factory(),
            'assignee_id' => User::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_NOT_STARTED,
            'start_date' => null,
            'baseline_due_date' => $due,
            'due_date' => $due,
            'completed_at' => null,
            'estimated_hours' => fake()->optional()->randomFloat(2, 1, 8),
        ];
    }
}