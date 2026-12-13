<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTemplateNested;
use App\Models\ProgrammeTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgrammeTemplateRequest extends FormRequest
{
    use ValidatesTemplateNested;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['sometimes', 'string', Rule::in([
                ProgrammeTemplate::TYPE_EVENT,
                ProgrammeTemplate::TYPE_CAMPAIGN,
                ProgrammeTemplate::TYPE_PROJECT,
                ProgrammeTemplate::TYPE_CYCLE,
            ])],
        ], $this->phaseNestedRules(), $this->itemNestedRules());
    }
}