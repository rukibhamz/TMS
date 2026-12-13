<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\RoutineCheck;
use App\Models\RoutineTemplate;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class RoutineTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_completing_today_and_ensure_tomorrow_preserves_yesterday_history(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 09:00:00')); // Monday

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        RoutineTemplate::factory()->create([
            'department_id' => $department->id,
            'owner_role' => 'staff',
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
        ]);

        Sanctum::actingAs($staff);

        $todayResponse = $this->getJson('/api/v1/routine-checks?date=2026-01-05')
            ->assertOk();

        $todayCheckId = $todayResponse->json('data.0.id');
        $this->assertNotNull($todayCheckId);

        $this->postJson("/api/v1/routine-checks/{$todayCheckId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', RoutineCheck::STATUS_DONE)
            ->assertJsonPath('data.occurrence_on', '2026-01-05');

        Carbon::setTestNow(Carbon::parse('2026-01-06 09:00:00')); // Tuesday

        $tomorrowResponse = $this->getJson('/api/v1/routine-checks?date=2026-01-06')
            ->assertOk();

        $this->assertCount(1, $tomorrowResponse->json('data'));
        $this->assertSame(RoutineCheck::STATUS_PENDING, $tomorrowResponse->json('data.0.status'));
        $this->assertSame('2026-01-06', $tomorrowResponse->json('data.0.occurrence_on'));
        $this->assertNotSame($todayCheckId, $tomorrowResponse->json('data.0.id'));

        $yesterday = RoutineCheck::query()->findOrFail($todayCheckId);
        $this->assertSame(RoutineCheck::STATUS_DONE, $yesterday->status);
        $this->assertSame('2026-01-05', $yesterday->occurrence_on->toDateString());
    }

    public function test_daily_template_does_not_create_saturday_occurrence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-10 09:00:00')); // Saturday

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        RoutineTemplate::factory()->create([
            'department_id' => $department->id,
            'owner_role' => 'staff',
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
        ]);

        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/routine-checks?date=2026-01-10')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseCount('routine_checks', 0);
    }

    public function test_staff_cannot_complete_another_users_check(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 09:00:00'));

        $department = Department::factory()->create();
        $owner = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $other = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        $template = RoutineTemplate::factory()->create([
            'department_id' => $department->id,
            'owner_role' => 'staff',
            'assignee_user_id' => $owner->id,
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
        ]);

        $check = RoutineCheck::factory()->create([
            'template_id' => $template->id,
            'user_id' => $owner->id,
            'occurrence_on' => '2026-01-05',
            'status' => RoutineCheck::STATUS_PENDING,
        ]);

        Sanctum::actingAs($other);

        $this->postJson("/api/v1/routine-checks/{$check->id}/complete")
            ->assertForbidden();

        $this->assertSame(RoutineCheck::STATUS_PENDING, $check->fresh()->status);
    }

    public function test_hod_can_create_template_for_own_department_staff_cannot(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($hod);

        $this->postJson('/api/v1/routine-templates', [
            'department_id' => $department->id,
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
            'check_text' => 'Open the doors',
            'owner_role' => 'staff',
        ])
            ->assertCreated()
            ->assertJsonPath('data.check_text', 'Open the doors');

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/routine-templates', [
            'department_id' => $department->id,
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
            'check_text' => 'Should fail',
            'owner_role' => 'staff',
        ])
            ->assertForbidden();
    }

    public function test_close_missed_marks_pending_yesterday_as_missed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-06 00:10:00')); // Tuesday

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        $template = RoutineTemplate::factory()->create([
            'department_id' => $department->id,
            'owner_role' => 'staff',
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
        ]);

        $pending = RoutineCheck::factory()->create([
            'template_id' => $template->id,
            'user_id' => $staff->id,
            'occurrence_on' => '2026-01-05',
            'status' => RoutineCheck::STATUS_PENDING,
        ]);

        $this->artisan('routines:close-missed')
            ->assertSuccessful();

        $this->assertDatabaseHas('routine_checks', [
            'id' => $pending->id,
            'status' => RoutineCheck::STATUS_MISSED,
        ]);
    }

    public function test_cannot_complete_already_done_check(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 09:00:00'));

        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        $template = RoutineTemplate::factory()->create([
            'department_id' => $department->id,
            'owner_role' => 'staff',
            'assignee_user_id' => $staff->id,
            'frequency' => RoutineTemplate::FREQUENCY_DAILY,
        ]);

        $check = RoutineCheck::factory()->create([
            'template_id' => $template->id,
            'user_id' => $staff->id,
            'occurrence_on' => '2026-01-05',
            'status' => RoutineCheck::STATUS_DONE,
            'done_by' => $staff->id,
            'done_at' => now(),
        ]);

        Sanctum::actingAs($staff);

        $this->postJson("/api/v1/routine-checks/{$check->id}/complete")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }
}
