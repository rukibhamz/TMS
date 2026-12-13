<?php

namespace App\Http\Requests;

use App\Models\Goal;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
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
            'goal_id' => ['required', 'integer', 'exists:goals,id'],
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['sometimes', 'string', Rule::in([
                Task::PRIORITY_LOW,
                Task::PRIORITY_MEDIUM,
                Task::PRIORITY_HIGH,
            ])],
            'status' => ['sometimes', 'string', Rule::in([
                Task::STATUS_NOT_STARTED,
                Task::STATUS_IN_PROGRESS,
                Task::STATUS_BLOCKED,
            ])],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['required', 'date'],
            'estimated_hours' => ['nullable', 'numeric'],
            'bucket_id' => ['nullable', 'integer', 'exists:task_buckets,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $goal = Goal::query()->with('period')->find($this->integer('goal_id'));

            if ($goal?->period?->isClosed()) {
                $validator->errors()->add('goal_id', 'The goal period is closed.');
            }
        });
    }
}