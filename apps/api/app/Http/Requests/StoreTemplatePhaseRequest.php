<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTemplatePhaseRequest extends FormRequest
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
            'phase_no' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'window_start_days' => ['required', 'integer'],
            'window_end_days' => ['required', 'integer'],
            'day_band' => ['nullable', 'string', 'max:64'],
        ];
    }
}