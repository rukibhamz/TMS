<?php

namespace App\Http\Requests;

use App\Models\ActivityReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateActivityReportRequest extends FormRequest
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
            'range' => ['required', 'string', Rule::in([
                ActivityReport::RANGE_DAILY,
                ActivityReport::RANGE_WEEKLY,
                ActivityReport::RANGE_MONTHLY,
            ])],
            'date' => ['nullable', 'date'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'save' => ['sometimes', 'boolean'],
        ];
    }
}
