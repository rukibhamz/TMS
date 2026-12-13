<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Goal;
use App\Models\Period;
use App\Models\Programme;
use App\Models\ScheduleItem;
use App\Models\Task;
use App\Models\TaskBucket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class TaskAssignmentScheduleBucketsTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_staff_cannot_view_unassigned_department_programme_task(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $programme = Programme::factory()->create([
            'department_id' => $department->id,
        ]);

        $task = Task::factory()->create([
            'goal_id' => null,
            'programme_id' => $programme->id,
            'assignee_id' => null,
            'created_by' => $hod->id,
        ]);

        Sanctum::actingAs($staff);

        $this->getJson("/api/v1/tasks/{$task->id}")->assertForbidden();
        $this->getJson('/api/v1/tasks')
            ->assertOk()
            ->assertJsonMissing(['id' => $task->id]);
    }

    public function test_assigning_task_adds_schedule_item_for_assignee_day(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $period = Period::factory()->create();
        $goal = Goal::factory()->create([
            'period_id' => $period->id,
            'department_id' => $department->id,
            'owner_user_id' => $hod->id,
        ]);

        Sanctum::actingAs($hod);

        $create = $this->postJson('/api/v1/tasks', [
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'title' => 'Prepare briefing pack',
            'due_date' => '2026-12-15',
            'start_date' => '2026-12-15',
            'priority' => 'medium',
        ])->assertCreated();

        $taskId = (int) $create->json('data.id');

        $item = ScheduleItem::query()
            ->where('user_id', $staff->id)
            ->where('task_id', $taskId)
            ->where('status', ScheduleItem::STATUS_PLANNED)
            ->first();

        $this->assertNotNull($item);
        $this->assertSame('2026-12-15', $item->date->toDateString());

        $this->postJson("/api/v1/tasks/{$taskId}/complete")->assertOk();

        $this->assertDatabaseHas('schedule_items', [
            'task_id' => $taskId,
            'status' => ScheduleItem::STATUS_DONE,
        ]);
    }

    public function test_hod_can_create_bucket_and_assign_task_to_it(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $period = Period::factory()->create();
        $goal = Goal::factory()->create([
            'period_id' => $period->id,
            'department_id' => $department->id,
            'owner_user_id' => $hod->id,
        ]);

        Sanctum::actingAs($hod);

        $bucket = $this->postJson('/api/v1/task-buckets', [
            'department_id' => $department->id,
            'name' => 'Week 50 delivery',
            'description' => 'Operational pack',
        ])->assertCreated()
            ->json('data');

        $this->assertSame('Week 50 delivery', $bucket['name']);

        $task = $this->postJson('/api/v1/tasks', [
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'title' => 'Bucketed task',
            'due_date' => '2026-12-16',
            'bucket_id' => $bucket['id'],
        ])->assertCreated();

        $this->assertSame($bucket['id'], $task->json('data.bucket_id'));

        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/task-buckets', [
            'department_id' => $department->id,
            'name' => 'Staff should not create',
        ])->assertForbidden();
    }
}
