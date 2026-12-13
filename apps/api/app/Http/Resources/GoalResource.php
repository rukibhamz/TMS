<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\Goal */
class GoalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level,
            'parent_goal_id' => $this->parent_goal_id,
            'period_id' => $this->period_id,
            'department_id' => $this->department_id,
            'owner_user_id' => $this->owner_user_id,
            'title' => $this->title,
            'description' => $this->description,
            'target_value' => $this->target_value,
            'unit' => $this->unit,
            'current_value' => $this->current_value,
            'weight' => $this->weight,
            'status' => $this->status,
            'progress_override' => $this->progress_override,
            'progress_override_reason' => $this->progress_override_reason,
            'progress' => $this->when(isset($this->progress), $this->progress),
            'created_at' => $this->formatDateTime($this->created_at),
            'updated_at' => $this->formatDateTime($this->updated_at),
        ];
    }

    private function formatDateTime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value)->toIso8601String();
    }
}