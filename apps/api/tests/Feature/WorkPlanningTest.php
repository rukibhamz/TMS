<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Goal;
use App\Models\InAppNotification;
use App\Models\Period;
use App\Models\ScheduleItem;
use App\Models\Task;
use App\Models\TaskBucket;
use App\Models\User;
use Database\Seeders\WorkflowDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class WorkPlanningTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    private User $staff;

    private User $hod;

    private User $other;

    private Goal $goal;

    protected function setUp(): void
    {
        parent::setUp();
        $department = Department::factory()->create();
        $this->staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $this->hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $this->other = $this->createUserWithRole('staff', ['department_id' => Department::factory()->create()->id]);
        $this->goal = Goal::factory()->create([
            'period_id' => Period::factory()->create(['status' => 'open'])->id,
            'department_id' => $department->id,
            'owner_user_id' => $this->staff->id,
        ]);
    }

    private function createTask(): int
    {
        Sanctum::actingAs($this->hod);

        return $this->postJson('/api/v1/tasks', [
            'title' => 'Send the weekly summary',
            'goal_id' => $this->goal->id,
            'assignee_id' => $this->staff->id,
            'due_date' => '2026-12-15',
        ])->assertCreated()->json('data.id');
    }

    public function test_permissions_are_applied_before_list_filters(): void
    {
        $id = $this->createTask();
        $bucket = TaskBucket::query()->create(['department_id' => $this->other->department_id, 'name' => 'Other team']);
        ScheduleItem::factory()->create(['user_id' => $this->other->id, 'task_id' => null]);
        foreach ([$this->hod, $this->staff] as $actor) {
            Sanctum::actingAs($actor);
            $this->getJson('/api/v1/schedule-items?user_id='.$this->other->id)->assertOk()->assertJsonCount(0, 'data');
            $this->getJson('/api/v1/task-buckets?department_id='.$bucket->department_id)->assertOk()->assertJsonCount(0, 'data');
            $this->getJson('/api/v1/schedule-items')->assertOk()->assertJsonCount(1, 'data');
            $this->patchJson("/api/v1/tasks/{$id}", ['assignee_id' => $this->other->id])->assertUnprocessable();
            $this->patchJson("/api/v1/tasks/{$id}", ['bucket_id' => $bucket->id])->assertUnprocessable();
            $this->postJson('/api/v1/tasks', [
                'title' => 'Out of scope', 'goal_id' => $this->goal->id,
                'assignee_id' => $this->other->id, 'due_date' => '2026-12-15',
            ])->assertUnprocessable();
        }
        $this->getJson('/api/v1/approvals')->assertForbidden();
        Sanctum::actingAs($this->createUserWithRole('finance'));
        $this->getJson('/api/v1/tasks')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/goals')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/approvals')->assertForbidden();
    }

    public function test_metrics_and_csv_respect_user_and_department_scope(): void
    {
        $this->createTask();
        Task::factory()->create(['assignee_id' => $this->other->id, 'due_date' => '2021-01-01']);
        foreach ([$this->staff, $this->hod] as $actor) {
            Sanctum::actingAs($actor);
            foreach (['query', 'export.csv'] as $route) {
                $this->postJson('/api/v1/charts/'.$route, [
                    'metric_key' => 'overdue_tasks', 'filters' => ['department_id' => $this->other->department_id],
                ])->assertForbidden();
                $this->postJson('/api/v1/charts/'.$route, [
                    'metric_key' => 'kpi_user', 'filters' => ['user_id' => $this->other->id],
                ])->assertForbidden();
            }
            $this->postJson('/api/v1/charts/query', ['metric_key' => 'tasks_by_status'])
                ->assertOk()->assertJsonPath('data.series.0.value', '1');
        }
    }

    public function test_week_filter_links_times_and_schedule_ownership(): void
    {
        $id = $this->createTask();
        Sanctum::actingAs($this->staff);
        $this->getJson('/api/v1/schedule-items?week_start=2026-12-07')->assertJsonCount(0, 'data');
        $item = $this->getJson('/api/v1/schedule-items?week_start=2026-12-14')
            ->assertJsonCount(1, 'data')->json('data.0.id');
        $this->patchJson("/api/v1/schedule-items/{$item}", ['end_time' => '07:00'])->assertUnprocessable();
        $this->patchJson("/api/v1/schedule-items/{$item}", ['status' => 'done'])->assertOk();
        Sanctum::actingAs($this->other);
        $this->postJson('/api/v1/schedule-items', [
            'date' => '2026-12-14', 'task_id' => $id, 'start_time' => '12:00', 'end_time' => '13:00',
        ])->assertUnprocessable();
    }

    public function test_assignment_completion_retry_reopen_and_history(): void
    {
        $id = $this->createTask();
        Sanctum::actingAs($this->staff);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->staff->id, 'type' => InAppNotification::TYPE_TASK_ASSIGNED]);
        $this->getJson('/api/v1/tasks')->assertJsonPath('data.0.can_update', true);
        $this->travelTo(now()->parse('2026-12-14 14:00'));
        $stamp = $this->patchJson("/api/v1/tasks/{$id}", ['status' => 'done'])
            ->assertOk()->json('data.completed_at');
        $this->assertNotNull($stamp);
        $this->assertDatabaseHas('schedule_items', ['task_id' => $id, 'status' => 'done']);
        $this->travel(4)->days();
        $this->postJson("/api/v1/tasks/{$id}/complete")->assertOk()
            ->assertJsonPath('data.completed_at', $stamp)->assertJsonPath('data.lateness', 'on_time');
        $this->assertSame(1, Task::findOrFail($id)->events()->where('type', 'completed')->count());
        $this->patchJson("/api/v1/tasks/{$id}", ['status' => 'in_progress'])
            ->assertOk()->assertJsonPath('data.completed_at', null);
        $this->assertDatabaseHas('schedule_items', ['task_id' => $id, 'status' => 'planned']);
    }

    public function test_reading_a_kpi_never_persists_or_replaces_the_period_snapshot(): void
    {
        $period = $this->goal->period;
        $path = "/api/v1/kpi/users/{$this->staff->id}?period_id={$period->id}&force=1";
        Sanctum::actingAs($this->staff);
        $this->getJson($path)->assertOk()->assertJsonPath('data.source', 'live');
        $this->assertDatabaseCount('kpi_snapshots', 0);
        $this->postJson('/api/v1/charts/query', ['metric_key' => 'kpi_department'])->assertForbidden();
        Sanctum::actingAs($this->createUserWithRole('admin'));
        $this->patchJson("/api/v1/periods/{$period->id}", ['status' => 'closed'])->assertOk();
        Sanctum::actingAs($this->staff);
        $stamp = $this->getJson($path)->assertOk()->assertJsonPath('data.source', 'snapshot')->json('data.computed_at');
        $this->travel(1)->hour();
        $this->getJson($path)->assertOk()->assertJsonPath('data.computed_at', $stamp);
    }

    public function test_chart_builder_goal_metric_and_saved_chart_contract(): void
    {
        Sanctum::actingAs($this->staff);
        $this->goal->update(['weight' => 1, 'current_value' => 3, 'target_value' => 4, 'status' => 'active']);
        $this->postJson('/api/v1/charts/query', ['metric_key' => 'goal_progress'])
            ->assertOk()->assertJsonPath('data.series.0.value', '75.00');
        $this->postJson('/api/v1/charts', [
            'title' => 'Goals', 'definition' => ['measure' => 'goal_progress', 'chart_type' => 'bar'],
        ])->assertCreated();
        $this->getJson('/api/v1/charts')->assertOk()->assertJsonPath('data.0.title', 'Goals');
        $csv = $this->get('/api/v1/charts/export.csv?metric_key=goal_progress')->assertOk();
        $this->assertStringContainsString('75.00', $csv->getContent());
    }

    public function test_extensions_cannot_be_duplicated_or_applied_after_completion(): void
    {
        $this->seed(WorkflowDefinitionSeeder::class);
        $id = $this->createTask();
        Sanctum::actingAs($this->staff);
        $data = ['new_due_date' => '2026-12-20', 'reason' => 'Waiting for review'];
        $extension = $this->postJson("/api/v1/tasks/{$id}/extensions", $data)->assertCreated()->json('data.id');
        $this->postJson("/api/v1/tasks/{$id}/extensions", $data)->assertUnprocessable();
        $this->postJson("/api/v1/tasks/{$id}/complete")->assertOk();
        Sanctum::actingAs($this->hod);
        $this->postJson("/api/v1/approvals/{$extension}/act", ['action' => 'approve'])->assertUnprocessable();
        $this->postJson("/api/v1/approvals/{$extension}/act", ['action' => 'reject'])->assertOk();
        $this->postJson("/api/v1/approvals/{$extension}/act", ['action' => 'reject'])->assertUnprocessable();
    }
}
