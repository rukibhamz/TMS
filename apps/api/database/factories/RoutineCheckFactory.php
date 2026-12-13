<?php

namespace Database\Factories;

use App\Models\RoutineCheck;
use App\Models\RoutineTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoutineCheck>
 */
class RoutineCheckFactory extends Factory
{
    protected $model = RoutineCheck::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => RoutineTemplate::factory(),
            'user_id' => User::factory(),
            'occurrence_on' => fake()->date(),
            'status' => RoutineCheck::STATUS_PENDING,
            'done_by' => null,
            'done_at' => null,
            'note' => null,
        ];
    }
}