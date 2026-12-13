<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ImportJob */
class ImportJobResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'department_id' => $this->department_id,
            'created_by' => $this->created_by,
            'source_type' => $this->source_type,
            'file_name' => $this->file_name,
            'stored_path' => $this->stored_path,
            'mapping' => $this->mapping,
            'status' => $this->status,
            'report' => $this->report,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}