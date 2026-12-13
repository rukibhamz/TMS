<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Department */
class DepartmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'parent_id' => $this->parent_id,
            'head_user_id' => $this->head_user_id,
            'parent' => $this->whenLoaded(
                'parent',
                fn () => new DepartmentResource($this->parent),
            ),
            'head_user' => $this->whenLoaded(
                'headUser',
                fn () => new UserResource($this->headUser),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
