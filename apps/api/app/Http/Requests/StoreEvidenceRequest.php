<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvidenceRequest extends FormRequest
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
        $maxKb = (int) ceil((int) config('evidence.max_bytes') / 1024);

        return [
            'attachable_type' => ['required', 'string', Rule::in(['task', 'schedule_item', 'goal', 'finance_request'])],
            'attachable_id' => ['required', 'integer', 'min:1'],
            'file' => [
                'required',
                'file',
                "max:{$maxKb}",
                'mimes:pdf,jpeg,jpg,png,gif,webp,doc,docx,xls,xlsx',
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}