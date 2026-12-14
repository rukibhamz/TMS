<?php

namespace App\Http\Requests;

use App\Models\Goal;
use App\Models\Period;
use App\Models\User;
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
            $actor = $this->user();
            if ($actor->hasRole('hod') && ! $actor->hasAnyRole(['admin', 'executive'])) {
                if (! $actor->department_id || $this->integer('department_id') !== $actor->department_id
                    || $this->input('level') === Goal::LEVEL_ORGANIZATION) {
                    $validator->errors()->add('department_id', 'Choose a goal in your own department.');
                }
                if (! User::query()->whereKey($this->integer('owner_user_id'))
                    ->where('department_id', $actor->department_id)->exists()) {
                    $validator->errors()->add('owner_user_id', 'Choose a member of your department.');
                }
            }

            if ($this->filled('parent_goal_id')) {
                $parent = Goal::query()->find($this->integer('parent_goal_id'));
                if (! $parent || $actor->cannot('view', $parent) || $parent->period_id !== $periodId) {
                    $validator->errors()->add('parent_goal_id', 'Choose an accessible parent in the same period.');
                }
            }

            if ($period?->isClosed()) {
                $validator->errors()->add('period_id', 'The selected period is closed.');
            }
        });
    }
}
