<?php

namespace App\Http\Requests;

use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreScorecardEntryRequest extends FormRequest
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
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'week_ending' => ['required', 'date'],
            'values' => ['sometimes', 'array'],
            'values.*' => ['nullable', 'numeric'],
            'serious_failure' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $weekEnding = (string) $this->input('week_ending');
            if ($weekEnding === '') {
                return;
            }

            $open = Period::query()
                ->where('status', Period::STATUS_OPEN)
                ->whereDate('starts_on', '<=', $weekEnding)
                ->whereDate('ends_on', '>=', $weekEnding)
                ->exists();

            if (! $open) {
                $validator->errors()->add('week_ending', 'No open period covers this scorecard week.');
            }

            $subjectId = $this->integer('user_id', $this->user()?->id ?? 0);
            $subject = User::query()->find($subjectId);
            if ($subject !== null && $this->user() !== null) {
                $policy = app(\App\Policies\ScorecardEntryPolicy::class);
                if (! $policy->createForUser($this->user(), $subject)) {
                    $validator->errors()->add('user_id', 'You cannot create a scorecard entry for this user.');
                }
            }
        });
    }
}