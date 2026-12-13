<?php

namespace App\Http\Requests;

use App\Models\ImportJob;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreImportRequest extends FormRequest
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
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'source_type' => ['sometimes', 'string', Rule::in([
                ImportJob::SOURCE_WORKBOOK,
                ImportJob::SOURCE_PLANNER,
            ])],
            'file' => [
                'required',
                File::types(['csv', 'txt', 'xlsx'])->max(10240),
            ],
        ];
    }
}