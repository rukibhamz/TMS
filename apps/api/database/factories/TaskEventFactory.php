<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskEvent>
 */
class TaskEventFactory extends Factory
{
    protected $model = TaskEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'actor_id' => User::factory(),
            'type' => TaskEvent::TYPE_CREATED,
            'old_value' => null,
            'new_value' => null,
        ];
    }
}