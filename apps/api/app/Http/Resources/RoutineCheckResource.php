<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\RoutineCheck */
class RoutineCheckResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'template_id' => $this->template_id,
            'user_id' => $this->user_id,
            'occurrence_on' => $this->formatDate($this->occurrence_on),
            'status' => $this->status,
            'done_by' => $this->done_by,
            'done_at' => $this->formatDateTime($this->done_at),
            'note' => $this->note,
            'template' => $this->whenLoaded(
                'template',
                fn () => new RoutineTemplateResource($this->template),
            ),
            'user' => $this->whenLoaded(
                'user',
                fn () => new UserResource($this->user),
            ),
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
