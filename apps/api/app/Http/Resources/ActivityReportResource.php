<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\ActivityReport */
class ActivityReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'generated_by' => $this->generated_by,
            'range_type' => $this->range_type,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'summary' => $this->summary,
            'generated_at' => $this->generated_at
                ? Carbon::parse($this->generated_at)->toIso8601String()
                : null,
            'created_at' => $this->created_at
                ? Carbon::parse($this->created_at)->toIso8601String()
                : null,
        ];
    }
}
