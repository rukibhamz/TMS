<?php

namespace App\Http\Requests\Concerns;

trait ValidatesTemplateNested
{
    /**
     * @return array<string, mixed>
     */
    protected function phaseNestedRules(): array
    {
        return [
            'phases' => ['sometimes', 'array'],
            'phases.*.phase_no' => ['required', 'integer', 'min:1'],
            'phases.*.name' => ['required', 'string', 'max:255'],
            'phases.*.window_start_days' => ['required', 'integer'],
            'phases.*.window_end_days' => ['required', 'integer'],
            'phases.*.day_band' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function itemNestedRules(): array
    {
        return [
            'items' => ['sometimes', 'array'],
            'items.*.ref' => ['required', 'string', 'max:64'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.area_key' => ['nullable', 'string', 'max:64'],
            'items.*.owner_role' => ['nullable', 'string', 'max:64'],
            'items.*.offset_days' => ['sometimes', 'integer'],
            'items.*.phase_id' => ['nullable', 'integer', 'exists:template_phases,id'],
            'items.*.phase_no' => ['nullable', 'integer', 'min:1'],
        ];
    }
}