<?php

namespace App\Http\Requests;

use App\Models\Goal;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    use Concerns\ValidatesTaskAssignment;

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
            'estimated_hours' => ['nullable', 'numeric', 'min:0'],
            'bucket_id' => ['nullable', 'integer', 'exists:task_buckets,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $goal = Goal::query()->with('period')->find($this->integer('goal_id'));
            $this->validateAssignment($validator);
            if (! $goal || $this->user()->cannot('view', $goal)) {
                $validator->errors()->add('goal_id', 'Choose a goal you can access.');
            }
            if ($this->filled('start_date') && ! $validator->errors()->any()
                && $this->date('start_date')->gt($this->date('due_date'))) {
                $validator->errors()->add('start_date', 'Start date must be on or before the due date.');
            }

            if (! $goal?->period || $goal->period->isClosed() || $goal->status === Goal::STATUS_ARCHIVED) {
                $validator->errors()->add('goal_id', 'Choose an active goal in an open period.');
            }
        });
    }
}
