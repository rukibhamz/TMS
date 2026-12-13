<?php

namespace App\Http\Requests;

use App\Models\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RunKpiSnapshotsRequest extends FormRequest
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
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'force' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $period = Period::query()->find($this->integer('period_id'));
            if ($period?->isClosed() && ! $this->boolean('force')) {
                $validator->errors()->add('period_id', 'Snapshots for a closed period require force=true.');
            }
        });
    }
}