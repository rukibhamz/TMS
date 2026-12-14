<?php

namespace App\Http\Resources;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin Task */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'goal_id' => $this->goal_id,
            'programme_id' => $this->programme_id,
            'template_item_id' => $this->template_item_id,
            'ref' => $this->ref,
            'phase_id' => $this->phase_id,
            'area_key' => $this->area_key,
            'owner_role' => $this->owner_role,
            'bucket_id' => $this->bucket_id,
            'assignee_id' => $this->assignee_id,
            'assignee_name' => $this->whenLoaded('assignee', fn () => $this->assignee->name),
            'can_update' => $this->when($this->resource->relationLoaded('goal'), fn () => $request->user()->can('update', $this->resource)),
            'can_extend' => $this->when($this->resource->relationLoaded('goal'), fn () => $request->user()->can('requestExtension', $this->resource)),
            'created_by' => $this->created_by,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'status' => $this->status,
            'start_date' => $this->formatDate($this->start_date),
            'baseline_due_date' => $this->formatDate($this->baseline_due_date),
            'due_date' => $this->formatDate($this->due_date),
            'completed_at' => $this->formatDateTime($this->completed_at),
            'estimated_hours' => $this->estimated_hours,
            'lateness' => $this->when(isset($this->lateness), $this->lateness),
            'created_at' => $this->formatDateTime($this->created_at),
            'updated_at' => $this->formatDateTime($this->updated_at),
        ];
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }

    private function formatDateTime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value)->toIso8601String();
    }
}
