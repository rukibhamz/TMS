<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLlmSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::in(['none', 'anthropic', 'openai', 'openai_compatible', 'azure_openai'])],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'base_url' => ['nullable', 'url', 'max:2048'],
            'model' => ['nullable', 'string', 'max:255'],
            'embedding_model' => ['nullable', 'string', 'max:255'],
            'azure_api_version' => ['nullable', 'string', 'max:64'],
        ];
    }
}
