<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTemplateItemRequest extends FormRequest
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
            'phase_id' => ['sometimes', 'integer', 'exists:template_phases,id'],
            'ref' => ['sometimes', 'string', 'max:64'],
            'title' => ['sometimes', 'string', 'max:255'],
            'area_key' => ['nullable', 'string', 'max:64'],
            'owner_role' => ['nullable', 'string', 'max:64'],
            'offset_days' => ['sometimes', 'integer'],
        ];
    }
}