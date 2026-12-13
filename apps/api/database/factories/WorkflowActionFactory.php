<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkflowAction;
use App\Models\WorkflowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowAction>
 */
class WorkflowActionFactory extends Factory
{
    protected $model = WorkflowAction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'step_id' => WorkflowStep::factory(),
            'actor_id' => User::factory(),
            'action' => 'approve',
            'comment' => null,
        ];
    }
}