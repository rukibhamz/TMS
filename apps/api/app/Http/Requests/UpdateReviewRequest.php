<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReviewRequest extends FormRequest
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
            'due_date' => ['sometimes', 'date'],
            'status' => ['sometimes', 'string', Rule::in([
                Review::STATUS_SCHEDULED,
                Review::STATUS_HELD,
                Review::STATUS_WAIVED,
            ])],
            'decision' => ['nullable', 'string', 'max:255'],
            'held_on' => ['nullable', 'date'],
            'question' => ['nullable', 'string'],
            'outcome_summary' => ['nullable', 'string'],
            'proof_link' => ['nullable', 'string', 'max:2048'],
        ];
    }
}