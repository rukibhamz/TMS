<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entra_oid' => $this->entra_oid,
            'name' => $this->name,
            'email' => $this->email,
            'job_title' => $this->job_title,
            'status' => $this->status,
            'department_id' => $this->department_id,
            'manager_id' => $this->manager_id,
            'roles' => $this->when(
                $this->relationLoaded('roles'),
                fn () => $this->roles->pluck('name')->values()->all(),
            ),
            'department' => $this->whenLoaded(
                'department',
                fn () => new DepartmentResource($this->department),
            ),
            'manager' => $this->whenLoaded(
                'manager',
                fn () => new UserResource($this->manager),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
