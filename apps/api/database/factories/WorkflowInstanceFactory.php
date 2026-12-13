<?php

namespace Database\Factories;

use App\Models\ExtensionRequest;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowInstance>
 */
class WorkflowInstanceFactory extends Factory
{
    protected $model = WorkflowInstance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'definition_id' => WorkflowDefinition::factory(),
            'subject_type' => ExtensionRequest::class,
            'subject_id' => ExtensionRequest::factory(),
            'status' => WorkflowInstance::STATUS_OPEN,
        ];
    }
}