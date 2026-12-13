<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChartQueryRequest extends FormRequest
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
            'metric_key' => ['required', 'string', 'max:120'],
            'filters' => ['nullable', 'array'],
            'filters.period_id' => ['sometimes', 'integer', 'exists:periods,id'],
            'filters.department_id' => ['sometimes', 'integer', 'exists:departments,id'],
            'filters.programme_id' => ['sometimes', 'integer', 'exists:programmes,id'],
            'filters.user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'filters.days' => ['sometimes', 'integer', 'min:1', 'max:730'],
            'filters.week_count' => ['sometimes', 'integer', 'min:1', 'max:52'],
            'chart_type' => ['sometimes', 'string', 'max:60'],
        ];
    }
}