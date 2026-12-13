<?php

namespace Database\Factories;

use App\Models\InAppNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InAppNotification>
 */
class InAppNotificationFactory extends Factory
{
    protected $model = InAppNotification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => InAppNotification::TYPE_TASK_DUE,
            'payload' => ['task_id' => 1],
            'read_at' => null,
        ];
    }
}