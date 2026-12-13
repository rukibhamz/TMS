<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSavedChartRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'definition' => ['required', 'array'],
            'definition.measure' => ['required', 'string', 'max:120'],
            'definition.grouping' => ['nullable', 'string', 'max:120'],
            'definition.filters' => ['nullable', 'array'],
            'definition.chart_type' => ['required', 'string', 'max:60'],
            'dashboard_id' => ['nullable', 'integer', 'exists:dashboards,id'],
        ];
    }
}