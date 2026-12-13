<?php

namespace Database\Factories;

use App\Models\ExtensionRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExtensionRequest>
 */
class ExtensionRequestFactory extends Factory
{
    protected $model = ExtensionRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $old = fake()->dateTimeBetween('+1 week', '+2 weeks');

        return [
            'task_id' => Task::factory(),
            'requested_by' => User::factory(),
            'old_due_date' => $old,
            'new_due_date' => fake()->dateTimeBetween($old, '+1 month'),
            'reason' => fake()->sentence(),
            'workflow_instance_id' => null,
            'status' => ExtensionRequest::STATUS_PENDING,
        ];
    }
}