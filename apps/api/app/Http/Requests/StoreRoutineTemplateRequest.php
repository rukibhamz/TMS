<?php

namespace App\Http\Requests;

use App\Models\RoutineTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoutineTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $user->hasRole('hod')) {
            return false;
        }

        $departmentId = (int) $this->input('department_id');

        return $user->department_id === $departmentId;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'frequency' => ['required', 'string', Rule::in([
                RoutineTemplate::FREQUENCY_DAILY,
                RoutineTemplate::FREQUENCY_WEEKLY,
                RoutineTemplate::FREQUENCY_MONTHLY,
            ])],
            'when_text' => ['nullable', 'string', 'max:255'],
            'check_text' => ['required', 'string'],
            'owner_role' => ['required', 'string', Rule::in(['staff', 'hod', 'executive', 'hr', 'admin'])],
            'assignee_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}