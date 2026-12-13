<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAppraisalScoresRequest extends FormRequest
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
            'summary' => ['nullable', 'string'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.criterion_id' => ['required', 'integer', 'exists:appraisal_criteria,id'],
            'scores.*.score' => ['required', 'numeric', 'min:1', 'max:5'],
            'scores.*.comment' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ((array) $this->input('scores', []) as $index => $row) {
                $score = (float) ($row['score'] ?? 0);
                $comment = trim((string) ($row['comment'] ?? ''));
                if (in_array($score, [1.0, 2.0, 5.0], true) && $comment === '') {
                    $validator->errors()->add("scores.{$index}.comment", 'A comment is required for scores of 1, 2, or 5.');
                }
            }
        });
    }
}