<?php

namespace Database\Factories;

use App\Models\WorkflowInstance;
use App\Models\WorkflowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowStep>
 */
class WorkflowStepFactory extends Factory
{
    protected $model = WorkflowStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instance_id' => WorkflowInstance::factory(),
            'step_key' => WorkflowStep::STEP_HOD,
            'status' => WorkflowStep::STATUS_PENDING,
            'acted_by' => null,
            'acted_at' => null,
            'comment' => null,
        ];
    }
}