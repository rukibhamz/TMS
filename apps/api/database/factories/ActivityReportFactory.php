<?php

namespace Database\Factories;

use App\Models\ActivityReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityReport>
 */
class ActivityReportFactory extends Factory
{
    protected $model = ActivityReport::class;

    public function definition(): array
    {
        $user = User::factory();

        return [
            'user_id' => $user,
            'generated_by' => $user,
            'range_type' => ActivityReport::RANGE_DAILY,
            'period_start' => now()->toDateString(),
            'period_end' => now()->toDateString(),
            'summary' => [
                'totals' => [
                    'tasks_completed' => 0,
                    'schedule_items_done' => 0,
                    'routines_done' => 0,
                ],
            ],
            'generated_at' => now(),
        ];
    }
}
