<?php

namespace App\Http\Requests;

use App\Models\ScheduleItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleItemRequest extends FormRequest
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
            'date' => ['sometimes', 'date'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', Rule::in([
                ScheduleItem::STATUS_PLANNED,
                ScheduleItem::STATUS_DONE,
            ])],
            'notes' => ['nullable', 'string'],
        ];
    }
}