<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTaskRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:255'],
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
                Task::STATUS_DONE,
                Task::STATUS_TO_VERIFY,
                Task::STATUS_N_A,
            ])],
            'start_date' => ['nullable', 'date'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0'],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'bucket_id' => ['sometimes', 'nullable', 'integer', 'exists:task_buckets,id'],
            'due_date' => ['prohibited'],
            'baseline_due_date' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if ($user === null) {
                return;
            }
            $this->validateAssignment($validator);
            $task = $this->route('task');
            if ($this->filled('start_date') && ! $validator->errors()->any()
                && $task->due_date && $this->date('start_date')->gt($task->due_date)) {
                $validator->errors()->add('start_date', 'Start date must be on or before the due date.');
            }

            if ($this->exists('assignee_id') && ! $user->hasAnyRole(['admin', 'hod'])) {
                $validator->errors()->add('assignee_id', 'Only HOD or admin can assign tasks.');
            }

            if ($this->exists('bucket_id') && ! $user->hasAnyRole(['admin', 'hod'])) {
                $validator->errors()->add('bucket_id', 'Only HOD or admin can set task buckets.');
            }
        });
    }
}
