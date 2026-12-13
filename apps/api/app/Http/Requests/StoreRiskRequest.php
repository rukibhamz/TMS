<?php

namespace App\Http\Requests;

use App\Models\Risk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRiskRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'area_key' => ['nullable', 'string', 'max:64'],
            'rating' => ['sometimes', 'string', Rule::in([
                Risk::RATING_RED,
                Risk::RATING_AMBER,
                Risk::RATING_GREEN,
            ])],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'mitigation' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'trigger' => ['nullable', 'string', 'max:255'],
            'escalation_route' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', Rule::in([
                Risk::STATUS_OPEN,
                Risk::STATUS_MITIGATING,
                Risk::STATUS_CLOSED,
            ])],
        ];
    }
}