<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinanceRequestRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:5000'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'category' => ['nullable', 'string', 'max:64'],
            'department_id' => ['sometimes', 'integer', 'exists:departments,id'],
            'submit' => ['sometimes', 'boolean'],
        ];
    }
}
