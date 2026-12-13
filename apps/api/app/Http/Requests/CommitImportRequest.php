<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommitImportRequest extends FormRequest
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
            'mapping' => ['sometimes', 'array'],
            'mapping.*' => ['nullable', 'string', 'max:255'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'programme_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}