<?php

namespace App\Http\Requests;

use App\Models\LookupList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLookupListRequest extends FormRequest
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
            'list_key' => ['required', 'string', Rule::in([
                LookupList::KEY_AREAS,
                LookupList::KEY_OWNER_ROLES,
                LookupList::KEY_RISK_RATINGS,
                LookupList::KEY_RISK_STATUSES,
                LookupList::KEY_OUTCOME_TYPES,
                LookupList::KEY_COMMITMENT_STATUSES,
                LookupList::KEY_WAIVER_REASONS,
            ])],
            'options' => ['required', 'array'],
            'options.*' => ['required', 'string', 'max:255'],
        ];
    }
}