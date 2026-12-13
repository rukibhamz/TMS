<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTemplatePhaseRequest extends FormRequest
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
            'phase_no' => ['sometimes', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'max:255'],
            'window_start_days' => ['sometimes', 'integer'],
            'window_end_days' => ['sometimes', 'integer'],
            'day_band' => ['nullable', 'string', 'max:64'],
        ];
    }
}