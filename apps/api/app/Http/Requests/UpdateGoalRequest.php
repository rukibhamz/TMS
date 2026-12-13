<?php

namespace App\Http\Requests;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGoalRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_value' => ['nullable', 'numeric'],
            'unit' => ['nullable', 'string', 'max:64'],
            'current_value' => ['sometimes', 'numeric'],
            'weight' => ['sometimes', 'numeric'],
            'status' => ['sometimes', 'string', Rule::in([Goal::STATUS_ACTIVE, Goal::STATUS_ARCHIVED])],
        ];
    }
}