<?php

namespace App\Http\Resources;

use App\Models\KpiSnapshot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin KpiSnapshot */
class KpiSnapshotResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'period_id' => $this->period_id,
            'period' => new PeriodResource($this->period),
            'source' => $this->resource->exists ? 'snapshot' : 'live',
            'metrics' => $this->metrics,
            'score' => $this->score,
            'computed_at' => $this->formatDateTime($this->computed_at),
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
