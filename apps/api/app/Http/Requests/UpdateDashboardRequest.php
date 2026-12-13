<?php

namespace App\Http\Requests;

use App\Models\Dashboard;
use App\Models\DashboardWidget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDashboardRequest extends FormRequest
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
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'layout' => ['sometimes', 'nullable', 'array'],
            'type' => ['sometimes', 'string', Rule::in([Dashboard::TYPE_OPERATIONAL, Dashboard::TYPE_CHART])],
            'owner_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'widgets' => ['sometimes', 'array'],
            'widgets.*.id' => ['sometimes', 'integer', 'exists:dashboard_widgets,id'],
            'widgets.*.type' => ['required_with:widgets', 'string', Rule::in([
                DashboardWidget::TYPE_TILE,
                DashboardWidget::TYPE_RAG_TABLE,
                DashboardWidget::TYPE_CHART,
                DashboardWidget::TYPE_DISCIPLINE_TABLE,
            ])],
            'widgets.*.metric_key' => ['required_with:widgets', 'string', 'max:120'],
            'widgets.*.title' => ['nullable', 'string', 'max:255'],
            'widgets.*.config' => ['nullable', 'array'],
            'widgets.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}