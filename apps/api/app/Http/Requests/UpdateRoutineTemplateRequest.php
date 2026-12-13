<?php

namespace App\Http\Requests;

use App\Models\RoutineTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoutineTemplateRequest extends FormRequest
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
            'frequency' => ['sometimes', 'string', Rule::in([
                RoutineTemplate::FREQUENCY_DAILY,
                RoutineTemplate::FREQUENCY_WEEKLY,
                RoutineTemplate::FREQUENCY_MONTHLY,
            ])],
            'when_text' => ['nullable', 'string', 'max:255'],
            'check_text' => ['sometimes', 'string'],
            'owner_role' => ['sometimes', 'string', Rule::in(['staff', 'hod', 'executive', 'hr', 'admin'])],
            'assignee_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}