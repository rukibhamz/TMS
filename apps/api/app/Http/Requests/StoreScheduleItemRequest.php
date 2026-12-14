<?php

namespace App\Http\Requests;

use App\Models\ScheduleItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleItemRequest extends FormRequest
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
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'task_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->where('assignee_id', $this->user()->id)->whereNull('deleted_at')],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', Rule::in([
                ScheduleItem::STATUS_PLANNED,
                ScheduleItem::STATUS_DONE,
            ])],
            'notes' => ['nullable', 'string'],
        ];
    }
}
