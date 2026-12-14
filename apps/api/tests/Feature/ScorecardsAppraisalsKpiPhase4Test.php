<?php

namespace Tests\Feature;

use App\Models\Appraisal;
use App\Models\AppraisalCriterion;
use App\Models\AppraisalCycle;
use App\Models\Department;
use App\Models\KpiSnapshot;
use App\Models\Period;
use App\Models\ScorecardEntry;
use App\Models\Task;
use Carbon\Carbon;
use Database\Seeders\ScorecardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ScorecardsAppraisalsKpiPhase4Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ScorecardSeeder::class);
    }

    public function test_scorecard_entry_save_computes_score(): void
    {
        $weekEnding = Carbon::parse('2026-06-12'); // Friday

        $department = Department::factory()->create();
        $period = Period::factory()->create([
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => Period::STATUS_OPEN,
        ]);

        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Task::factory()->create([
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
            'status' => Task::STATUS_DONE,
            'baseline_due_date' => '2026-06-11',
            'due_date' => '2026-06-11',
            'completed_at' => '2026-06-11 15:00:00',
        ]);

        Sanctum::actingAs($staff);

        $response = $this->postJson('/api/v1/scorecard-entries', [
            'week_ending' => $weekEnding->toDateString(),
        ])->assertCreated();

        $this->assertSame('50.00', $response->json('data.score'));
        $entry = ScorecardEntry::query()->where('user_id', $staff->id)->first();
        $this->assertNotNull($entry);
        $this->assertSame('2026-06-12', $entry->week_ending->toDateString());
        $this->assertSame(50.0, (float) $entry->score);
    }

    public function test_appraisal_submit_acknowledge_finalize_flow(): void
    {
        $department = Department::factory()->create();
        $period = Period::factory()->create([
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => Period::STATUS_OPEN,
        ]);

        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $hr = $this->createUserWithRole('hr');

        $cycle = AppraisalCycle::factory()->create([
            'period_id' => $period->id,
            'status' => AppraisalCycle::STATUS_DRAFT,
        ]);
        $criterion = AppraisalCriterion::factory()->create([
            'cycle_id' => $cycle->id,
            'weight' => '100.00',
        ]);

        Sanctum::actingAs($hr);
        $this->postJson("/api/v1/appraisal-cycles/{$cycle->id}/open")->assertOk();

        $appraisal = Appraisal::factory()->create([
            'cycle_id' => $cycle->id,
            'user_id' => $staff->id,
            'appraiser_id' => $hod->id,
            'status' => Appraisal::STATUS_DRAFT,
        ]);

        Sanctum::actingAs($hod);
        $this->patchJson("/api/v1/appraisals/{$appraisal->id}", [
            'scores' => [
                [
                    'criterion_id' => $criterion->id,
                    'score' => 4,
                    'comment' => null,
                ],
            ],
        ])->assertOk();

        $this->postJson("/api/v1/appraisals/{$appraisal->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', Appraisal::STATUS_SUBMITTED)
            ->assertJsonPath('data.total_score', '4.00');

        Sanctum::actingAs($staff);
        $this->postJson("/api/v1/appraisals/{$appraisal->id}/acknowledge")
            ->assertOk()
            ->assertJsonPath('data.status', Appraisal::STATUS_ACKNOWLEDGED);

        Sanctum::actingAs($hr);
        $this->postJson("/api/v1/appraisals/{$appraisal->id}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', Appraisal::STATUS_FINALIZED)
            ->assertJsonPath('data.total_score', '4.00');
    }

    public function test_kpi_snapshot_created_and_second_run_without_force_is_unchanged(): void
    {
        $department = Department::factory()->create();
        $period = Period::factory()->create([
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => Period::STATUS_OPEN,
        ]);

        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hr = $this->createUserWithRole('hr');

        ScorecardEntry::factory()->create([
            'user_id' => $staff->id,
            'week_ending' => '2026-06-12',
            'score' => '80.00',
            'values' => [],
            'entered_by' => $staff->id,
        ]);

        Sanctum::actingAs($hr);

        $first = $this->postJson('/api/v1/kpi/snapshots/run', [
            'period_id' => $period->id,
        ])->assertOk();

        $snapshot = KpiSnapshot::query()
            ->where('entity_type', KpiSnapshot::ENTITY_USER)
            ->where('entity_id', $staff->id)
            ->where('period_id', $period->id)
            ->first();

        $this->assertNotNull($snapshot);
        $this->assertSame('48.00', (string) $snapshot->score);
        $this->postJson('/api/v1/kpi/snapshots/run', [
            'period_id' => $period->id,
            'force' => true,
        ])->assertForbidden();
        $computedAt = $snapshot->computed_at;

        $this->postJson('/api/v1/kpi/snapshots/run', [
            'period_id' => $period->id,
            'force' => false,
        ])->assertOk();

        $snapshot->refresh();
        $this->assertTrue($computedAt->equalTo($snapshot->computed_at));
        $this->assertSame((string) $snapshot->score, (string) $snapshot->fresh()->score);
    }
}
