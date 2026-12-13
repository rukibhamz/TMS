<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\ProgrammeTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgrammeTemplate>
 */
class ProgrammeTemplateFactory extends Factory
{
    protected $model = ProgrammeTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => fake()->words(3, true).' Template',
            'type' => ProgrammeTemplate::TYPE_EVENT,
        ];
    }
}
