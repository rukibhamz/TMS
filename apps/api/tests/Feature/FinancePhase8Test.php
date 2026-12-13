<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Evidence;
use App\Models\FinanceRequest;
use App\Models\InAppNotification;
use App\Models\WorkflowDefinition;
use Database\Seeders\WorkflowDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class FinancePhase8Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WorkflowDefinitionSeeder::class);
    }

    public function test_staff_submits_low_amount_hod_approves_without_finance_step(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $create = $this->postJson('/api/v1/finance-requests', [
            'title' => 'Office supplies',
            'amount' => '250.50',
            'category' => 'supplies',
            'submit' => true,
        ])->assertCreated();

        $id = (int) $create->json('data.id');
        $this->assertSame(FinanceRequest::STATUS_PENDING, $create->json('data.status'));
        $this->assertCount(1, $create->json('data.workflow_instance.steps'));
        $this->assertSame('hod', $create->json('data.workflow_instance.steps.0.step_key'));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $hod->id,
            'type' => InAppNotification::TYPE_FINANCE_SUBMITTED,
        ]);

        Sanctum::actingAs($hod);
        $this->postJson("/api/v1/finance-requests/{$id}/act", [
            'action' => 'approve',
        ])->assertOk()
            ->assertJsonPath('data.status', FinanceRequest::STATUS_APPROVED);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $staff->id,
            'type' => InAppNotification::TYPE_FINANCE_APPROVED,
        ]);
    }

    public function test_high_amount_requires_finance_after_hod(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $finance = $this->createUserWithRole('finance', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);
        $id = (int) $this->postJson('/api/v1/finance-requests', [
            'title' => 'Event venue',
            'amount' => '2500.00',
            'submit' => true,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('workflow_definitions', [
            'key' => WorkflowDefinition::KEY_FINANCE_REQUEST,
        ]);

        Sanctum::actingAs($hod);
        $afterHod = $this->postJson("/api/v1/finance-requests/{$id}/act", [
            'action' => 'approve',
        ])->assertOk();

        $this->assertSame(FinanceRequest::STATUS_PENDING, $afterHod->json('data.status'));
        $steps = $afterHod->json('data.workflow_instance.steps');
        $this->assertCount(2, $steps);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $finance->id,
            'type' => InAppNotification::TYPE_FINANCE_NEEDS_FINANCE,
        ]);

        Sanctum::actingAs($finance);
        $this->postJson("/api/v1/finance-requests/{$id}/act", [
            'action' => 'approve',
        ])->assertOk()
            ->assertJsonPath('data.status', FinanceRequest::STATUS_APPROVED);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $staff->id,
            'type' => InAppNotification::TYPE_FINANCE_APPROVED,
        ]);
    }

    public function test_other_department_hod_cannot_act(): void
    {
        $deptA = Department::factory()->create();
        $deptB = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $deptA->id]);
        $hodB = $this->createUserWithRole('hod', ['department_id' => $deptB->id]);

        Sanctum::actingAs($staff);
        $id = (int) $this->postJson('/api/v1/finance-requests', [
            'title' => 'Travel',
            'amount' => '100.00',
            'submit' => true,
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($hodB);
        $this->postJson("/api/v1/finance-requests/{$id}/act", [
            'action' => 'approve',
        ])->assertForbidden();
    }

    public function test_requester_can_attach_evidence_and_finance_can_list_it(): void
    {
        Storage::fake('local');

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $finance = $this->createUserWithRole('finance', ['department_id' => $department->id]);
        $outsider = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);
        $id = (int) $this->postJson('/api/v1/finance-requests', [
            'title' => 'Quote needed',
            'amount' => '1200.00',
            'submit' => true,
        ])->assertCreated()->json('data.id');

        $upload = $this->post('/api/v1/evidence', [
            'attachable_type' => 'finance_request',
            'attachable_id' => $id,
            'file' => UploadedFile::fake()->create('quote.pdf', 80, 'application/pdf'),
        ])->assertCreated();

        $evidenceId = (int) $upload->json('data.id');
        $this->assertSame(Evidence::STATUS_PENDING, $upload->json('data.status'));
        $this->assertSame(FinanceRequest::class, Evidence::query()->findOrFail($evidenceId)->attachable_type);

        Sanctum::actingAs($finance);
        $this->getJson("/api/v1/evidence?attachable_type=finance_request&attachable_id={$id}")
            ->assertOk()
            ->assertJsonFragment(['id' => $evidenceId]);

        $this->getJson("/api/v1/evidence/{$evidenceId}/download-url")
            ->assertOk()
            ->assertJsonStructure(['url']);

        Sanctum::actingAs($outsider);
        $this->getJson("/api/v1/evidence/{$evidenceId}")
            ->assertForbidden();
    }
}
