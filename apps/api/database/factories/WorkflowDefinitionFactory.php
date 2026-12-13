<?php

namespace Database\Factories;

use App\Models\WorkflowDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowDefinition>
 */
class WorkflowDefinitionFactory extends Factory
{
    protected $model = WorkflowDefinition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(),
            'name' => fake()->words(3, true),
            'config' => ['steps' => [['key' => 'hod']]],
        ];
    }

    public function taskExtension(): static
    {
        return $this->state(fn () => [
            'key' => WorkflowDefinition::KEY_TASK_EXTENSION,
            'name' => 'Task due date extension',
            'config' => ['steps' => [['key' => 'hod']]],
        ]);
    }
}