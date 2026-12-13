<?php

namespace Database\Factories;

use App\Models\Dashboard;
use App\Models\DashboardWidget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DashboardWidget>
 */
class DashboardWidgetFactory extends Factory
{
    protected $model = DashboardWidget::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dashboard_id' => Dashboard::factory(),
            'type' => DashboardWidget::TYPE_TILE,
            'metric_key' => 'open_red_risks',
            'title' => fake()->sentence(3),
            'config' => null,
            'sort_order' => 0,
        ];
    }
}