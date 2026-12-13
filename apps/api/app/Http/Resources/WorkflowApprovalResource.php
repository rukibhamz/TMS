<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property \App\Models\ExtensionRequest $resource
 */
class WorkflowApprovalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $extension = $this->resource;
        $extension->loadMissing('task', 'workflowInstance.steps');

        return [
            'extension_request' => new ExtensionRequestResource($extension),
            'task' => new TaskResource($extension->task),
            'workflow_instance_id' => $extension->workflow_instance_id,
            'pending_step' => $extension->workflowInstance?->steps
                ->firstWhere('status', 'pending'),
        ];
    }
}