<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class StoreExtensionRequest extends FormRequest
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
        /** @var Task $task */
        $task = $this->route('task');

        return [
            'new_due_date' => ['required', 'date', 'after:'.($task->due_date?->toDateString() ?? 'today')],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
