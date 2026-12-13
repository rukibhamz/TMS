<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSavedChartRequest extends FormRequest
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
            'definition' => ['sometimes', 'array'],
            'definition.measure' => ['required_with:definition', 'string', 'max:120'],
            'definition.grouping' => ['nullable', 'string', 'max:120'],
            'definition.filters' => ['nullable', 'array'],
            'definition.chart_type' => ['required_with:definition', 'string', 'max:60'],
            'dashboard_id' => ['sometimes', 'nullable', 'integer', 'exists:dashboards,id'],
        ];
    }
}