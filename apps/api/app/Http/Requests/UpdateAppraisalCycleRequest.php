<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppraisalCycleRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:255'],
            'opens_on' => ['nullable', 'date'],
            'closes_on' => ['nullable', 'date'],
            'criteria' => ['sometimes', 'array', 'min:1'],
            'criteria.*.name' => ['required_with:criteria', 'string', 'max:255'],
            'criteria.*.description' => ['nullable', 'string'],
            'criteria.*.weight' => ['required_with:criteria', 'numeric', 'min:0'],
        ];
    }
}