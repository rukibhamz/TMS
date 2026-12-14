<?php

namespace App\Http\Requests;

use App\Models\Programme;
use App\Models\ProgrammeTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgrammeRequest extends FormRequest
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
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'template_id' => ['nullable', 'integer', Rule::exists('programme_templates', 'id')->where('department_id', $this->integer('department_id'))->whereNull('deleted_at')],
            'type' => ['sometimes', 'string', Rule::in([
                ProgrammeTemplate::TYPE_EVENT,
                ProgrammeTemplate::TYPE_CAMPAIGN,
                ProgrammeTemplate::TYPE_PROJECT,
                ProgrammeTemplate::TYPE_CYCLE,
            ])],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'tier' => ['nullable', 'string', 'max:64'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['sometimes', 'string', Rule::in([
                Programme::STATUS_PLANNED,
                Programme::STATUS_ACTIVE,
                Programme::STATUS_COMPLETED,
                Programme::STATUS_CANCELLED,
            ])],
            'date_status' => ['prohibited'],
        ];
    }
}
