<?php

namespace App\Http\Requests;

use App\Models\Goal;
use App\Models\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGoalRequest extends FormRequest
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
            'level' => ['required', 'string', Rule::in([
                Goal::LEVEL_ORGANIZATION,
                Goal::LEVEL_DEPARTMENT,
                Goal::LEVEL_INDIVIDUAL,
            ])],
            'parent_goal_id' => ['nullable', 'integer', 'exists:goals,id'],
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'owner_user_id' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_value' => ['nullable', 'numeric'],
            'unit' => ['nullable', 'string', 'max:64'],
            'current_value' => ['sometimes', 'numeric'],
            'weight' => ['sometimes', 'numeric'],
            'status' => ['sometimes', 'string', Rule::in([Goal::STATUS_ACTIVE, Goal::STATUS_ARCHIVED])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $periodId = $this->integer('period_id');
            $period = Period::query()->find($periodId);

            if ($period?->isClosed()) {
                $validator->errors()->add('period_id', 'The selected period is closed.');
            }
        });
    }
}