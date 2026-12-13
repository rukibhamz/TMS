<?php

namespace Database\Factories;

use App\Models\ScheduleItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleItem>
 */
class ScheduleItemFactory extends Factory
{
    protected $model = ScheduleItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('now', '+1 month'),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'task_id' => null,
            'description' => fake()->optional()->sentence(),
            'status' => ScheduleItem::STATUS_PLANNED,
            'notes' => null,
        ];
    }
}