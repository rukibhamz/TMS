<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\Risk */
class RiskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'programme_id' => $this->programme_id,
            'title' => $this->title,
            'area_key' => $this->area_key,
            'rating' => $this->rating,
            'owner_id' => $this->owner_id,
            'mitigation' => $this->mitigation,
            'deadline' => $this->formatDate($this->deadline),
            'trigger' => $this->trigger,
            'escalation_route' => $this->escalation_route,
            'status' => $this->status,
            'incomplete' => $this->isIncomplete(),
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