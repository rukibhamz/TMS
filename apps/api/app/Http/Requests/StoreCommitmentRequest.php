<?php

namespace App\Http\Requests;

use App\Models\Commitment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommitmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'programme_id' => ['required', 'integer', 'exists:programmes,id'],
            'outcome_type' => ['nullable', 'string', 'max:64'],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'next_action' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in([
                Commitment::STATUS_OPEN,
                Commitment::STATUS_IN_PROGRESS,
                Commitment::STATUS_DELIVERED,
                Commitment::STATUS_WAIVED,
            ])],
            'pathway_stage' => ['nullable', 'string', 'max:64'],
            'proof_data' => ['nullable', 'string', 'max:2048'],
            'proof_testimony' => ['nullable', 'string', 'max:2048'],
            'proof_artefact' => ['nullable', 'string', 'max:2048'],
            'proof_story' => ['nullable', 'string', 'max:2048'],
            'system_record_ref' => ['nullable', 'string', 'max:255'],
        ];
    }
}