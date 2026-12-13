<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOutputTargetRequest extends FormRequest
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
            'role' => ['required', 'string', 'max:64'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'metric_key' => ['required', 'string', 'max:128'],
            'target' => ['required', 'numeric'],
        ];
    }
}