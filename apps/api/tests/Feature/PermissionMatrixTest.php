<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class PermissionMatrixTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_staff_cannot_list_audit_logs(): void
    {
        Sanctum::actingAs($this->createUserWithRole('staff'));

        $this->getJson('/api/v1/audit-logs')->assertForbidden();
    }

    public function test_admin_can_list_audit_logs(): void
    {
        Sanctum::actingAs($this->createUserWithRole('admin'));

        $this->getJson('/api/v1/audit-logs')->assertOk();
    }

    public function test_staff_cannot_patch_other_users(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $other = User::factory()->create(['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/v1/users/{$other->id}", [
            'job_title' => 'Updated',
        ])->assertForbidden();
    }

    public function test_admin_can_assign_role_and_department(): void
    {
        $this->seedRoles();

        $admin = $this->createUserWithRole('admin');
        $target = User::factory()->create();
        $department = Department::factory()->create();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/users/{$target->id}", [
            'department_id' => $department->id,
            'roles' => ['hod'],
            'job_title' => 'Head of Department',
        ])
            ->assertOk()
            ->assertJsonPath('data.department_id', $department->id)
            ->assertJsonPath('data.job_title', 'Head of Department')
            ->assertJsonPath('data.roles.0', 'hod');
    }

    public function test_staff_cannot_list_all_users(): void
    {
        Sanctum::actingAs($this->createUserWithRole('staff'));

        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_staff_cannot_access_integrations_or_create_buckets(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/integrations/microsoft')->assertForbidden();
        $this->getJson('/api/v1/integrations/llm')->assertForbidden();
        $this->postJson('/api/v1/task-buckets', [
            'department_id' => $department->id,
            'name' => 'Blocked',
        ])->assertForbidden();
        $this->postJson('/api/v1/chat', [
            'message' => 'Department summary',
        ])->assertForbidden();
    }

    public function test_hod_can_list_department_users_but_not_audit_logs(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        User::factory()->create(['department_id' => $department->id]);

        Sanctum::actingAs($hod);

        $this->getJson('/api/v1/users')->assertOk();
        $this->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->getJson('/api/v1/task-buckets')->assertOk();
    }

    public function test_staff_assignment_queue_is_empty_even_with_unassigned_flag(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/tasks?unassigned=1')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_finance_can_list_finance_requests_but_not_audit_or_integrations(): void
    {
        $department = Department::factory()->create();
        $finance = $this->createUserWithRole('finance', ['department_id' => $department->id]);

        Sanctum::actingAs($finance);

        $this->getJson('/api/v1/finance-requests')->assertOk();
        $this->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->getJson('/api/v1/integrations/microsoft')->assertForbidden();
        $this->postJson('/api/v1/finance-requests', [
            'title' => 'Blocked create',
            'amount' => '10.00',
        ])->assertForbidden();
    }

    public function test_staff_cannot_see_other_users_finance_requests(): void
    {
        $deptA = Department::factory()->create();
        $deptB = Department::factory()->create();
        $staffA = $this->createUserWithRole('staff', ['department_id' => $deptA->id]);
        $staffB = $this->createUserWithRole('staff', ['department_id' => $deptB->id]);

        Sanctum::actingAs($staffA);
        $id = (int) $this->postJson('/api/v1/finance-requests', [
            'title' => 'Private spend',
            'amount' => '50.00',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($staffB);
        $this->getJson("/api/v1/finance-requests/{$id}")->assertForbidden();

        $ids = collect($this->getJson('/api/v1/finance-requests')->assertOk()->json('data'))
            ->pluck('id')
            ->all();
        $this->assertNotContains($id, $ids);
    }
}