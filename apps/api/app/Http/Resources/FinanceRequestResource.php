<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\FinanceRequest */
class FinanceRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'requester_id' => $this->requester_id,
            'department_id' => $this->department_id,
            'title' => $this->title,
            'description' => $this->description,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'category' => $this->category,
            'status' => $this->status,
            'workflow_instance_id' => $this->workflow_instance_id,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'requester' => $this->whenLoaded('requester', fn () => new UserResource($this->requester)),
            'department' => $this->whenLoaded('department', fn () => new DepartmentResource($this->department)),
            'evidence' => $this->whenLoaded(
                'evidence',
                fn () => EvidenceResource::collection($this->evidence),
            ),
            'workflow_instance' => $this->whenLoaded('workflowInstance', function () {
                return [
                    'id' => $this->workflowInstance?->id,
                    'status' => $this->workflowInstance?->status,
                    'steps' => $this->workflowInstance?->steps?->map(fn ($step) => [
                        'id' => $step->id,
                        'step_key' => $step->step_key,
                        'status' => $step->status,
                        'acted_by' => $step->acted_by,
                        'acted_at' => $step->acted_at?->toIso8601String(),
                        'comment' => $step->comment,
                    ])->values(),
                ];
            }),
        ];
    }
}
