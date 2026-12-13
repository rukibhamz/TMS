<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\RoutineTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoutineTemplate>
 */
class RoutineTemplateFactory extends Factory
{
    protected $model = RoutineTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
            'when_text' => fake()->optional()->time('H:i'),
            'check_text' => fake()->sentence(),
            'owner_role' => 'staff',
            'assignee_user_id' => null,
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }
}