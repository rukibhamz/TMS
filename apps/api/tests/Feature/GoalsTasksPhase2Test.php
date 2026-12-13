<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Goal;
use App\Models\Period;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\Task;
use App\Services\Tasks\TaskService;
use Carbon\Carbon;
use Database\Seeders\WorkflowDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class GoalsTasksPhase2Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WorkflowDefinitionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_baseline_due_date_is_immutable_and_due_date_changes_only_via_extension(): void
    {
        $department = Department::factory()->create();
        $period = Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $goal = Goal::factory()->create([
            'period_id' => $period->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
        ]);

        Sanctum::actingAs($staff);

        $create = $this->postJson('/api/v1/tasks', [
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'title' => 'Deliver report',
            'due_date' => '2026-02-01',
        ])->assertCreated();

        $taskId = $create->json('data.id');
        $this->assertSame('2026-02-01', $create->json('data.baseline_due_date'));
        $this->assertSame('2026-02-01', $create->json('data.due_date'));

        $this->patchJson("/api/v1/tasks/{$taskId}", [
            'due_date' => '2026-02-15',
        ])->assertStatus(422);

        $task = Task::query()->findOrFail($taskId);
        $this->assertSame('2026-02-01', $task->due_date->toDateString());

        $this->postJson("/api/v1/tasks/{$taskId}/extensions", [
            'new_due_date' => '2026-02-20',
            'reason' => 'Waiting on inputs',
        ])->assertCreated();

        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        Sanctum::actingAs($hod);

        $approvalId = $task->extensionRequests()->firstOrFail()->id;

        $this->postJson("/api/v1/approvals/{$approvalId}/act", [
            'action' => 'approve',
        ])->assertOk();

        $task->refresh();
        $this->assertSame('2026-02-01', $task->baseline_due_date->toDateString());
        $this->assertSame('2026-02-20', $task->due_date->toDateString());
    }

    public function test_complete_marks_late_and_late_extension_approved(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-10 12:00:00'));

        $department = Department::factory()->create();
        $period = Period::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $goal = Goal::factory()->create([
            'period_id' => $period->id,
            'owner_user_id' => $staff->id,
            'department_id' => $department->id,
        ]);

        $lateTask = Task::factory()->create([
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
            'baseline_due_date' => '2026-02-01',
            'due_date' => '2026-02-01',
        ]);

        Sanctum::actingAs($staff);

        $this->postJson("/api/v1/tasks/{$lateTask->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.lateness', TaskService::LATENESS_LATE);

        $extendedTask = Task::factory()->create([
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
            'baseline_due_date' => '2026-02-01',
            'due_date' => '2026-02-15',
        ]);

        $this->postJson("/api/v1/tasks/{$extendedTask->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.lateness', TaskService::LATENESS_LATE_EXTENSION_APPROVED);
    }

    public function test_goal_rollup_uses_weighted_children_and_override_requires_reason(): void
    {
        $period = Period::factory()->create();
        $owner = $this->createUserWithRole('executive');

        $parent = Goal::factory()->create([
            'level' => Goal::LEVEL_DEPARTMENT,
            'period_id' => $period->id,
            'owner_user_id' => $owner->id,
            'target_value' => null,
        ]);

        Goal::factory()->create([
            'parent_goal_id' => $parent->id,
            'period_id' => $period->id,
            'owner_user_id' => $owner->id,
            'target_value' => 100,
            'current_value' => 50,
            'weight' => 1,
        ]);

        Goal::factory()->create([
            'parent_goal_id' => $parent->id,
            'period_id' => $period->id,
            'owner_user_id' => $owner->id,
            'target_value' => 100,
            'current_value' => 100,
            'weight' => 3,
        ]);

        Sanctum::actingAs($owner);

        $this->getJson("/api/v1/goals/{$parent->id}/progress")
            ->assertOk()
            ->assertJsonPath('data.progress', '0.8750');

        $this->patchJson("/api/v1/goals/{$parent->id}/progress-override", [
            'progress' => 0.5,
        ])->assertStatus(422);

        $this->patchJson("/api/v1/goals/{$parent->id}/progress-override", [
            'progress' => 0.5,
            'reason' => 'Manual adjustment',
        ])->assertOk()
            ->assertJsonPath('data.progress', '0.5000');
    }

    public function test_closed_period_forbids_goal_and_task_writes(): void
    {
        $department = Department::factory()->create();
        $closed = Period::factory()->create(['status' => Period::STATUS_CLOSED]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        $openPeriod = Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $goal = Goal::factory()->create([
            'period_id' => $closed->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
        ]);

        Sanctum::actingAs($hod);

        $this->postJson('/api/v1/goals', [
            'level' => Goal::LEVEL_DEPARTMENT,
            'period_id' => $closed->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
            'title' => 'Blocked goal',
        ])->assertStatus(422);

        $this->patchJson("/api/v1/goals/{$goal->id}", [
            'title' => 'Updated',
        ])->assertForbidden();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/tasks', [
            'goal_id' => Goal::factory()->create([
                'period_id' => $closed->id,
                'owner_user_id' => $staff->id,
            ])->id,
            'assignee_id' => $staff->id,
            'title' => 'Should fail',
            'due_date' => '2026-03-01',
        ])->assertStatus(422);

        $openGoal = Goal::factory()->create([
            'period_id' => $openPeriod->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
        ]);

        $openGoalTask = Task::factory()->create([
            'goal_id' => $openGoal->id,
            'assignee_id' => $staff->id,
            'created_by' => $hod->id,
        ]);

        $openPeriod->update(['status' => Period::STATUS_CLOSED]);

        $this->patchJson("/api/v1/tasks/{$openGoalTask->id}", [
            'title' => 'Nope',
        ])->assertForbidden();
    }

    public function test_staff_cannot_approve_extension_but_hod_can(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $goal = Goal::factory()->create([
            'period_id' => Period::factory()->create()->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
        ]);
        $task = Task::factory()->create([
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
            'due_date' => '2026-03-01',
            'baseline_due_date' => '2026-03-01',
        ]);

        Sanctum::actingAs($staff);

        $extensionId = $this->postJson("/api/v1/tasks/{$task->id}/extensions", [
            'new_due_date' => '2026-03-15',
            'reason' => 'Need more time',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/v1/approvals/{$extensionId}/act", [
            'action' => 'approve',
        ])->assertForbidden();

        Sanctum::actingAs($hod);

        $this->postJson("/api/v1/approvals/{$extensionId}/act", [
            'action' => 'approve',
        ])->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_generate_week_from_template_is_idempotent(): void
    {
        $staff = $this->createUserWithRole('staff');

        ScheduleTemplate::factory()->create([
            'role' => 'staff',
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'activity' => 'Planning',
        ]);

        Sanctum::actingAs($staff);

        $first = $this->postJson('/api/v1/schedule-items/generate-week', [
            'week_start' => '2026-01-05',
        ])->assertOk();

        $second = $this->postJson('/api/v1/schedule-items/generate-week', [
            'week_start' => '2026-01-05',
        ])->assertOk();

        $this->assertCount(1, $first->json('data'));
        $this->assertCount(1, $second->json('data'));
        $this->assertDatabaseCount('schedule_items', 1);
    }

    public function test_permission_smoke_for_goals_and_tasks(): void
    {
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $otherStaff = $this->createUserWithRole('staff', ['department_id' => $otherDepartment->id]);
        $period = Period::factory()->create();

        $ownGoal = Goal::factory()->create([
            'period_id' => $period->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
        ]);

        $otherGoal = Goal::factory()->create([
            'period_id' => $period->id,
            'department_id' => $otherDepartment->id,
            'owner_user_id' => $otherStaff->id,
        ]);

        $ownTask = Task::factory()->create([
            'goal_id' => $ownGoal->id,
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
        ]);

        $otherTask = Task::factory()->create([
            'goal_id' => $otherGoal->id,
            'assignee_id' => $otherStaff->id,
            'created_by' => $otherStaff->id,
        ]);

        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/goals')->assertOk();
        $this->getJson("/api/v1/goals/{$ownGoal->id}")->assertOk();
        $this->getJson("/api/v1/goals/{$otherGoal->id}")->assertForbidden();

        $this->getJson('/api/v1/tasks')->assertOk();
        $this->getJson("/api/v1/tasks/{$ownTask->id}")->assertOk();
        $this->getJson("/api/v1/tasks/{$otherTask->id}")->assertForbidden();
    }
}