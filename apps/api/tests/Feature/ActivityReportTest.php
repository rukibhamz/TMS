<?php

namespace Tests\Feature;

use App\Models\ActivityReport;
use App\Models\Department;
use App\Models\Goal;
use App\Models\Period;
use App\Models\RoutineCheck;
use App\Models\RoutineTemplate;
use App\Models\ScheduleItem;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ActivityReportTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_staff_can_generate_daily_report_from_completed_work(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-07 18:00:00')); // Wednesday

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $period = Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $goal = Goal::factory()->create([
            'period_id' => $period->id,
            'owner_user_id' => $staff->id,
            'department_id' => $department->id,
            'level' => Goal::LEVEL_INDIVIDUAL,
        ]);

        $task = Task::factory()->create([
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
            'status' => Task::STATUS_DONE,
            'baseline_due_date' => '2026-01-07',
            'due_date' => '2026-01-07',
            'completed_at' => '2026-01-07 15:00:00',
        ]);

        ScheduleItem::factory()->create([
            'user_id' => $staff->id,
            'date' => '2026-01-07',
            'status' => ScheduleItem::STATUS_DONE,
            'description' => 'Draft briefing',
        ]);

        $template = RoutineTemplate::factory()->create([
            'department_id' => $department->id,
            'owner_role' => 'staff',
            'assignee_user_id' => $staff->id,
        ]);

        RoutineCheck::factory()->create([
            'template_id' => $template->id,
            'user_id' => $staff->id,
            'occurrence_on' => '2026-01-07',
            'status' => RoutineCheck::STATUS_DONE,
            'done_by' => $staff->id,
            'done_at' => '2026-01-07 09:30:00',
        ]);

        Sanctum::actingAs($staff);

        $response = $this->getJson('/api/v1/reports/activity?range=daily&date=2026-01-07&save=1')
            ->assertOk()
            ->assertJsonPath('data.totals.tasks_completed', 1)
            ->assertJsonPath('data.totals.schedule_items_done', 1)
            ->assertJsonPath('data.totals.routines_done', 1)
            ->assertJsonPath('data.tasks.0.id', $task->id);

        $this->assertNotEmpty($response->json('data.narrative'));
        $this->assertTrue(
            ActivityReport::query()
                ->where('user_id', $staff->id)
                ->where('range_type', ActivityReport::RANGE_DAILY)
                ->whereDate('period_start', '2026-01-07')
                ->whereDate('period_end', '2026-01-07')
                ->exists(),
        );
    }

    public function test_staff_cannot_generate_report_for_another_user(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $other = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/reports/activity?range=weekly&user_id='.$other->id)
            ->assertForbidden();
    }

    public function test_csv_export_returns_download(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-07 12:00:00'));

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $this->get('/api/v1/reports/activity.csv?range=daily&date=2026-01-07')
            ->assertOk()
            ->assertHeader('content-disposition');
    }
}
