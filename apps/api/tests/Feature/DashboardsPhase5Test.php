<?php

namespace Tests\Feature;

use App\Models\Dashboard;
use App\Models\DashboardWidget;
use App\Models\Department;
use App\Models\Period;
use App\Models\Task;
use Database\Seeders\WorkflowDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class DashboardsPhase5Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WorkflowDefinitionSeeder::class);
    }

    public function test_tasks_by_status_metric_returns_series(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Task::factory()->create([
            'assignee_id' => $staff->id,
            'status' => Task::STATUS_DONE,
            'created_by' => $staff->id,
        ]);
        Task::factory()->create([
            'assignee_id' => $staff->id,
            'status' => Task::STATUS_IN_PROGRESS,
            'created_by' => $staff->id,
        ]);

        Sanctum::actingAs($staff);

        $response = $this->postJson('/api/v1/charts/query', [
            'metric_key' => 'tasks_by_status',
            'filters' => ['department_id' => $department->id],
            'chart_type' => 'bar',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.type', 'series')
            ->assertJsonStructure([
                'data' => [
                    'metric_key',
                    'as_of',
                    'type',
                    'series' => [
                        ['label', 'value'],
                    ],
                ],
            ]);
    }

    public function test_dashboard_data_returns_as_of_and_widget_payloads(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        $dashboard = Dashboard::factory()->create([
            'department_id' => $department->id,
            'type' => Dashboard::TYPE_OPERATIONAL,
            'name' => 'Dept operational',
        ]);

        DashboardWidget::factory()->create([
            'dashboard_id' => $dashboard->id,
            'type' => DashboardWidget::TYPE_TILE,
            'metric_key' => 'open_red_risks',
            'sort_order' => 0,
        ]);

        Sanctum::actingAs($hod);

        $this->getJson("/api/v1/dashboards/{$dashboard->id}/data")
            ->assertOk()
            ->assertJsonStructure([
                'dashboard_id',
                'as_of',
                'widgets' => [
                    [
                        'id',
                        'type',
                        'metric_key',
                        'metric' => ['metric_key', 'as_of', 'type'],
                    ],
                ],
            ]);
    }

    public function test_chart_query_endpoint_works(): void
    {
        Period::factory()->create(['status' => Period::STATUS_OPEN]);
        Sanctum::actingAs($this->createUserWithRole('staff'));
        $this->postJson('/api/v1/charts/query', ['metric_key' => 'kpi_organization'])->assertForbidden();

        Sanctum::actingAs($this->createUserWithRole('executive'));

        $this->postJson('/api/v1/charts/query', [
            'metric_key' => 'kpi_organization',
            'filters' => [],
            'chart_type' => 'scalar',
        ])->assertOk()
            ->assertJsonPath('data.metric_key', 'kpi_organization')
            ->assertJsonPath('data.type', 'scalar');
    }

    public function test_staff_from_other_department_cannot_view_operational_dashboard(): void
    {
        $departmentA = Department::factory()->create();
        $departmentB = Department::factory()->create();

        $staffB = $this->createUserWithRole('staff', ['department_id' => $departmentB->id]);

        $dashboard = Dashboard::factory()->create([
            'department_id' => $departmentA->id,
            'type' => Dashboard::TYPE_OPERATIONAL,
        ]);

        Sanctum::actingAs($staffB);

        $this->getJson("/api/v1/dashboards/{$dashboard->id}")
            ->assertForbidden();

        $this->getJson("/api/v1/dashboards/{$dashboard->id}/data")
            ->assertForbidden();
    }
}
