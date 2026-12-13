<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOutputTargetRequest extends FormRequest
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
            'role' => ['sometimes', 'string', 'max:64'],
            'day_of_week' => ['sometimes', 'integer', 'min:1', 'max:7'],
            'metric_key' => ['sometimes', 'string', 'max:128'],
            'target' => ['sometimes', 'numeric'],
        ];
    }
}