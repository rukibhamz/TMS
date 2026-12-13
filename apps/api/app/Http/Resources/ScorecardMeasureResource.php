<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ScorecardMeasure */
class ScorecardMeasureResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'definition_id' => $this->definition_id,
            'name' => $this->name,
            'weight' => $this->weight,
            'target' => $this->target,
            'source_type' => $this->source_type,
            'metric_key' => $this->metric_key,
            'sort_order' => $this->sort_order,
        ];
    }
}