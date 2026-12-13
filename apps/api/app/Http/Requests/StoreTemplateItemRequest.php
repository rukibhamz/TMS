<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTemplateItemRequest extends FormRequest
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
            'phase_id' => ['required', 'integer', 'exists:template_phases,id'],
            'ref' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'area_key' => ['nullable', 'string', 'max:64'],
            'owner_role' => ['nullable', 'string', 'max:64'],
            'offset_days' => ['sometimes', 'integer'],
        ];
    }
}