<?php

namespace App\Http\Requests;

use App\Models\ScorecardDefinition;
use App\Models\ScorecardMeasure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScorecardDefinitionRequest extends FormRequest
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
            'role' => ['sometimes', 'string', 'max:64'],
            'scoring_style' => ['sometimes', 'string', Rule::in([
                ScorecardDefinition::SCORING_WEIGHTED,
                ScorecardDefinition::SCORING_TARGET,
            ])],
            'name' => ['sometimes', 'string', 'max:255'],
            'version' => ['sometimes', 'integer', 'min:1'],
            'active' => ['sometimes', 'boolean'],
            'measures' => ['sometimes', 'array', 'min:1'],
            'measures.*.name' => ['required_with:measures', 'string', 'max:255'],
            'measures.*.weight' => ['nullable', 'numeric', 'min:0'],
            'measures.*.target' => ['nullable', 'numeric', 'min:0'],
            'measures.*.source_type' => ['required_with:measures', 'string', Rule::in([
                ScorecardMeasure::SOURCE_AUTO,
                ScorecardMeasure::SOURCE_ENTERED,
                ScorecardMeasure::SOURCE_ASSESSED,
            ])],
            'measures.*.metric_key' => ['nullable', 'string', 'max:64'],
            'measures.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}