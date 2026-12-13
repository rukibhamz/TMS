<?php

namespace Database\Seeders;

use App\Models\Dashboard;
use App\Models\DashboardWidget;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DashboardSeeder extends Seeder
{
    public function run(): void
    {
        $department = Department::query()->where('name', 'Events')->first()
            ?? Department::query()->orderBy('id')->first();

        if ($department === null) {
            $department = Department::factory()->create(['name' => 'Events']);
        }

        $dashboard = Dashboard::query()->firstOrCreate(
            [
                'department_id' => $department->id,
                'type' => Dashboard::TYPE_OPERATIONAL,
                'name' => 'Operational workbook',
            ],
            [
                'layout' => null,
                'owner_user_id' => null,
            ],
        );

        if ($dashboard->widgets()->exists()) {
            return;
        }

        $tiles = [
            ['metric_key' => 'programmes_inside_days', 'title' => 'Programmes inside 90 days', 'config' => ['filters' => ['days' => 90]]],
            ['metric_key' => 'programme_overdue_items', 'title' => 'Programme overdue items'],
            ['metric_key' => 'programme_to_verify', 'title' => 'Items to verify'],
            ['metric_key' => 'open_red_risks', 'title' => 'Open red risks'],
            ['metric_key' => 'commitments_overdue', 'title' => 'Overdue commitments'],
            ['metric_key' => 'reviews_overdue', 'title' => 'Reviews overdue'],
            ['metric_key' => 'reviews_due_30', 'title' => 'Reviews due in 30 days'],
        ];

        $sort = 0;
        foreach ($tiles as $tile) {
            DashboardWidget::query()->create([
                'dashboard_id' => $dashboard->id,
                'type' => DashboardWidget::TYPE_TILE,
                'metric_key' => $tile['metric_key'],
                'title' => $tile['title'],
                'config' => $tile['config'] ?? null,
                'sort_order' => $sort++,
            ]);
        }

        DashboardWidget::query()->create([
            'dashboard_id' => $dashboard->id,
            'type' => DashboardWidget::TYPE_RAG_TABLE,
            'metric_key' => 'programme_readiness_table',
            'title' => 'Programme readiness',
            'sort_order' => $sort++,
        ]);

        DashboardWidget::query()->create([
            'dashboard_id' => $dashboard->id,
            'type' => DashboardWidget::TYPE_DISCIPLINE_TABLE,
            'metric_key' => 'operating_discipline',
            'title' => 'Operating discipline',
            'sort_order' => $sort,
        ]);
    }
}