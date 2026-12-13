<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\Appraisal */
class AppraisalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cycle_id' => $this->cycle_id,
            'user_id' => $this->user_id,
            'appraiser_id' => $this->appraiser_id,
            'status' => $this->status,
            'total_score' => $this->total_score,
            'summary' => $this->summary,
            'submitted_at' => $this->formatDateTime($this->submitted_at),
            'acknowledged_at' => $this->formatDateTime($this->acknowledged_at),
            'disputed_at' => $this->formatDateTime($this->disputed_at),
            'dispute_reason' => $this->dispute_reason,
            'finalized_at' => $this->formatDateTime($this->finalized_at),
            'scores' => AppraisalScoreResource::collection($this->whenLoaded('scores')),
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