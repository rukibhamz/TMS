<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Programme;
use App\Models\ProgrammeTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Programme>
 */
class ProgrammeFactory extends Factory
{
    protected $model = Programme::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'template_id' => ProgrammeTemplate::factory(),
            'type' => 'event',
            'name' => fake()->words(3, true),
            'location' => fake()->optional()->city(),
            'tier' => fake()->optional()->randomElement(['A', 'B', 'C']),
            'start_date' => null,
            'end_date' => null,
            'status' => Programme::STATUS_PLANNED,
            'date_status' => Programme::DATE_TO_BE_SET,
        ];
    }

    public function withDate(string $start = '2026-06-01', ?string $end = '2026-06-03'): static
    {
        return $this->state(fn (): array => [
            'start_date' => $start,
            'end_date' => $end,
            'date_status' => Programme::DATE_SET,
            'status' => Programme::STATUS_ACTIVE,
            'type' => 'event',
        ]);
    }
}
