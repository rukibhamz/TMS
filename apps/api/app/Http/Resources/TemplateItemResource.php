<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\TemplateItem */
class TemplateItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'template_id' => $this->template_id,
            'phase_id' => $this->phase_id,
            'ref' => $this->ref,
            'title' => $this->title,
            'area_key' => $this->area_key,
            'owner_role' => $this->owner_role,
            'offset_days' => $this->offset_days,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}