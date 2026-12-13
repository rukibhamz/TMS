<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class DepartmentPeriodTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_admin_can_create_department_and_period(): void
    {
        Sanctum::actingAs($this->createUserWithRole('admin'));

        $this->postJson('/api/v1/departments', [
            'name' => 'Events',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Events');

        $this->postJson('/api/v1/periods', [
            'name' => 'Q1 2026',
            'type' => Period::TYPE_QUARTER,
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-03-31',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Q1 2026');
    }

    public function test_authenticated_user_can_list_periods(): void
    {
        Period::factory()->count(2)->create();

        Sanctum::actingAs($this->createUserWithRole('staff'));

        $this->getJson('/api/v1/periods')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_can_update_department_parent_and_head(): void
    {
        $admin = $this->createUserWithRole('admin');
        $head = $this->createUserWithRole('hod');
        $parent = Department::factory()->create(['name' => 'Corporate']);
        $child = Department::factory()->create(['name' => 'Events']);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/departments/{$child->id}", [
            'name' => 'Events & Experiences',
            'parent_id' => $parent->id,
            'head_user_id' => $head->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Events & Experiences')
            ->assertJsonPath('data.parent_id', $parent->id)
            ->assertJsonPath('data.head_user_id', $head->id);
    }
}