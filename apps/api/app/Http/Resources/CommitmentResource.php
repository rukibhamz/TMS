<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\Commitment */
class CommitmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'programme_id' => $this->programme_id,
            'outcome_type' => $this->outcome_type,
            'counterparty' => $this->counterparty,
            'owner_id' => $this->owner_id,
            'next_action' => $this->next_action,
            'deadline' => $this->formatDate($this->deadline),
            'status' => $this->status,
            'pathway_stage' => $this->pathway_stage,
            'proof_data' => $this->proof_data,
            'proof_testimony' => $this->proof_testimony,
            'proof_artefact' => $this->proof_artefact,
            'proof_story' => $this->proof_story,
            'system_record_ref' => $this->system_record_ref,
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