<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\ExtensionRequest;
use App\Models\Programme;
use App\Models\ProgrammeTemplate;
use App\Models\Risk;
use App\Models\Task;
use App\Models\TemplateItem;
use App\Models\TemplatePhase;
use App\Services\Programmes\ReadinessService;
use Carbon\Carbon;
use Database\Seeders\WorkflowDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ProgrammesPhase3Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WorkflowDefinitionSeeder::class);
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_programme_creation_generates_once_and_can_return_to_undated(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        Sanctum::actingAs($hod);
        $template = ProgrammeTemplate::factory()->create(['department_id' => $department->id]);
        $phase = TemplatePhase::factory()->create(['template_id' => $template->id]);
        TemplateItem::factory()->create(['template_id' => $template->id, 'phase_id' => $phase->id, 'offset_days' => 2]);
        $id = $this->postJson('/api/v1/programmes', [
            'department_id' => $department->id, 'template_id' => $template->id,
            'type' => 'event', 'name' => 'Annual meeting', 'start_date' => '2026-12-14',
        ])->assertCreated()->json('data.id');
        $this->assertSame('2026-12-16', Task::where('programme_id', $id)->sole()->due_date->toDateString());
        $this->postJson("/api/v1/programmes/{$id}/generate-tasks")->assertJsonPath('created', 0);
        $this->patchJson("/api/v1/programmes/{$id}", ['start_date' => null])
            ->assertOk()->assertJsonPath('data.date_status', Programme::DATE_TO_BE_SET);
        $this->postJson("/api/v1/programmes/{$id}/generate-tasks")->assertUnprocessable();
    }

    public function test_generate_tasks_from_template_sets_due_as_start_plus_offset(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        $template = ProgrammeTemplate::factory()->create();
        $phase = TemplatePhase::factory()->create(['template_id' => $template->id]);
        TemplateItem::factory()->create([
            'template_id' => $template->id,
            'phase_id' => $phase->id,
            'ref' => 'A1',
            'offset_days' => -10,
        ]);
        TemplateItem::factory()->create([
            'template_id' => $template->id,
            'phase_id' => $phase->id,
            'ref' => 'A2',
            'offset_days' => 0,
        ]);

        $programme = Programme::factory()->create([
            'department_id' => $department->id,
            'template_id' => $template->id,
            'start_date' => '2026-06-15',
            'date_status' => Programme::DATE_SET,
        ]);

        Sanctum::actingAs($hod);

        $this->postJson("/api/v1/programmes/{$programme->id}/generate-tasks")
            ->assertOk()
            ->assertJsonPath('created', 2);

        $tasks = Task::query()->where('programme_id', $programme->id)->orderBy('ref')->get();
        $this->assertCount(2, $tasks);

        $a1 = $tasks->firstWhere('ref', 'A1');
        $a2 = $tasks->firstWhere('ref', 'A2');

        $this->assertSame('2026-06-05', $a1->due_date->toDateString());
        $this->assertSame('2026-06-05', $a1->baseline_due_date->toDateString());
        $this->assertNull($a1->assignee_id);
        $this->assertNull($a1->goal_id);
        $this->assertSame(Task::STATUS_NOT_STARTED, $a1->status);

        $this->assertSame('2026-06-15', $a2->due_date->toDateString());
        $this->assertSame('2026-06-15', $a2->baseline_due_date->toDateString());
        $this->assertNull($a2->assignee_id);
        $this->assertNull($a2->goal_id);
        $this->assertSame(Task::STATUS_NOT_STARTED, $a2->status);
    }

    public function test_changing_programme_date_recalculates_open_items_not_done_or_extended(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        $template = ProgrammeTemplate::factory()->create();
        $phase = TemplatePhase::factory()->create(['template_id' => $template->id]);
        TemplateItem::factory()->create([
            'template_id' => $template->id,
            'phase_id' => $phase->id,
            'ref' => 'A1',
            'offset_days' => -10,
        ]);
        TemplateItem::factory()->create([
            'template_id' => $template->id,
            'phase_id' => $phase->id,
            'ref' => 'A2',
            'offset_days' => 0,
        ]);
        TemplateItem::factory()->create([
            'template_id' => $template->id,
            'phase_id' => $phase->id,
            'ref' => 'A3',
            'offset_days' => 5,
        ]);

        $programme = Programme::factory()->create([
            'department_id' => $department->id,
            'template_id' => $template->id,
            'start_date' => '2026-06-15',
            'date_status' => Programme::DATE_SET,
        ]);

        Sanctum::actingAs($hod);
        $this->postJson("/api/v1/programmes/{$programme->id}/generate-tasks")->assertOk();

        $doneTask = Task::query()->where('programme_id', $programme->id)->where('ref', 'A2')->firstOrFail();
        $extendedTask = Task::query()->where('programme_id', $programme->id)->where('ref', 'A1')->firstOrFail();
        $openTask = Task::query()->where('programme_id', $programme->id)->where('ref', 'A3')->firstOrFail();

        $this->postJson("/api/v1/tasks/{$doneTask->id}/complete")->assertOk();

        $extendedDue = '2026-06-20';
        $extendedTask->due_date = $extendedDue;
        $extendedTask->save();

        ExtensionRequest::factory()->create([
            'task_id' => $extendedTask->id,
            'requested_by' => $hod->id,
            'old_due_date' => $extendedTask->baseline_due_date,
            'new_due_date' => $extendedDue,
            'status' => ExtensionRequest::STATUS_APPROVED,
        ]);

        $this->patchJson("/api/v1/programmes/{$programme->id}", [
            'start_date' => '2026-07-01',
        ])->assertOk();

        $doneTask->refresh();
        $extendedTask->refresh();
        $openTask->refresh();

        $this->assertSame('2026-06-15', $doneTask->due_date->toDateString());
        $this->assertSame('2026-06-20', $extendedTask->due_date->toDateString());
        $this->assertSame('2026-07-06', $openTask->due_date->toDateString());
        $this->assertSame('2026-07-06', $openTask->baseline_due_date->toDateString());
    }

    public function test_readiness_excludes_n_a_and_flags_to_verify_rag(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-01 12:00:00'));

        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $programme = Programme::factory()->withDate('2026-09-01')->create([
            'department_id' => $department->id,
        ]);

        $creator = $hod->id;
        $past = '2026-07-15';

        Task::factory()->create([
            'programme_id' => $programme->id,
            'goal_id' => null,
            'created_by' => $creator,
            'status' => Task::STATUS_DONE,
            'due_date' => $past,
            'baseline_due_date' => $past,
        ]);
        Task::factory()->create([
            'programme_id' => $programme->id,
            'goal_id' => null,
            'created_by' => $creator,
            'status' => Task::STATUS_NOT_STARTED,
            'due_date' => $past,
            'baseline_due_date' => $past,
        ]);
        Task::factory()->create([
            'programme_id' => $programme->id,
            'goal_id' => null,
            'created_by' => $creator,
            'status' => Task::STATUS_N_A,
            'due_date' => $past,
            'baseline_due_date' => $past,
        ]);
        Task::factory()->create([
            'programme_id' => $programme->id,
            'goal_id' => null,
            'created_by' => $creator,
            'status' => Task::STATUS_TO_VERIFY,
            'due_date' => $past,
            'baseline_due_date' => $past,
        ]);

        Sanctum::actingAs($hod);

        $this->getJson("/api/v1/programmes/{$programme->id}/readiness")
            ->assertOk()
            ->assertJsonPath('due_to_date', 3)
            ->assertJsonPath('done', 1)
            ->assertJsonPath('to_verify', 1)
            ->assertJsonPath('rag', ReadinessService::RAG_TO_VERIFY);
    }

    public function test_amber_risk_incomplete_flag(): void
    {
        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $programme = Programme::factory()->create(['department_id' => $department->id]);

        Sanctum::actingAs($hod);

        $create = $this->postJson('/api/v1/risks', [
            'programme_id' => $programme->id,
            'title' => 'Supply delay',
            'rating' => Risk::RATING_AMBER,
        ])->assertCreated();

        $riskId = $create->json('data.id');
        $this->assertTrue($create->json('data.incomplete'));

        $this->getJson("/api/v1/risks/{$riskId}")
            ->assertOk()
            ->assertJsonPath('data.incomplete', true);

        $this->patchJson("/api/v1/risks/{$riskId}", [
            'owner_id' => $hod->id,
            'mitigation' => 'Alternate supplier engaged',
            'deadline' => '2026-08-01',
            'trigger' => 'Lead time exceeds 14 days',
            'escalation_route' => 'HOD then executive',
        ])->assertOk()
            ->assertJsonPath('data.incomplete', false);
    }

    public function test_import_handles_bom_quoted_newlines_and_missing_dates(): void
    {
        $department = Department::factory()->create();
        Sanctum::actingAs($this->createUserWithRole('hod', ['department_id' => $department->id]));
        $csv = "\xEF\xBB\xBFref,title,due_date,programme_name\nA,\"Plan\nmeeting\",2026-12-14,Forum\nB,Missing,,Forum\n";
        $csv .= "C,Impossible,2026-02-30,Forum\nD,Relative,tomorrow,Forum\n";
        $id = $this->post('/api/v1/imports', [
            'department_id' => $department->id,
            'file' => UploadedFile::fake()->createWithContent('quoted.csv', $csv),
        ])->assertCreated()->json('data.id');
        $keys = ['ref', 'title', 'due_date', 'programme_name'];
        $this->postJson("/api/v1/imports/{$id}/preview", ['mapping' => array_combine($keys, $keys)])
            ->assertOk()->assertJsonCount(4, 'rows')->assertJsonPath('rows.0.data.title', "Plan\nmeeting")
            ->assertJsonPath('rows.1.problems.0.code', 'missing_due_date')
            ->assertJsonPath('rows.2.problems.0.code', 'missing_due_date')
            ->assertJsonPath('rows.3.problems.0.code', 'missing_due_date');
        $this->postJson("/api/v1/imports/{$id}/commit")
            ->assertOk()->assertJsonPath('summary.created', 1)->assertJsonPath('summary.skipped', 3);
        $this->assertDatabaseHas('programmes', ['name' => 'Forum']);
    }

    public function test_import_csv_idempotent_and_past_due_to_verify(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10 12:00:00'));

        $department = Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        Sanctum::actingAs($hod);

        $csv = <<<'CSV'
Ref,Title,Area,Owner,Offset days,Due date,Programme
IMP-1,Past checklist item,Ops,hod,,2026-06-01,Summer Gala
IMP-2,Future checklist item,Ops,hod,,2026-07-01,Summer Gala
CSV;

        $file = UploadedFile::fake()->createWithContent('checklist.csv', $csv);

        $upload = $this->post('/api/v1/imports', [
            'department_id' => $department->id,
            'file' => $file,
        ])->assertCreated();

        $importJobId = $upload->json('data.id');

        $mapping = [
            'ref' => 'Ref',
            'title' => 'Title',
            'area_key' => 'Area',
            'owner_role' => 'Owner',
            'offset_days' => 'Offset days',
            'due_date' => 'Due date',
            'programme_name' => 'Programme',
        ];

        $this->postJson("/api/v1/imports/{$importJobId}/preview", [
            'mapping' => $mapping,
            'programme_name' => 'Summer Gala',
        ])->assertOk();

        $firstCommit = $this->postJson("/api/v1/imports/{$importJobId}/commit", [
            'mapping' => $mapping,
            'programme_name' => 'Summer Gala',
        ])->assertOk();

        $programmeId = $firstCommit->json('summary.programme_id');
        $this->assertSame(2, $firstCommit->json('summary.created'));

        $tasks = Task::query()->where('programme_id', $programmeId)->orderBy('ref')->get();
        $this->assertCount(2, $tasks);
        $this->assertSame(Task::STATUS_TO_VERIFY, $tasks->firstWhere('ref', 'IMP-1')->status);
        $this->assertSame(Task::STATUS_NOT_STARTED, $tasks->firstWhere('ref', 'IMP-2')->status);

        $finished = $tasks->firstWhere('ref', 'IMP-1');
        $finished->update(['status' => Task::STATUS_DONE, 'completed_at' => now(), 'due_date' => '2026-06-15']);
        $secondCommit = $this->postJson("/api/v1/imports/{$importJobId}/commit", [
            'mapping' => $mapping,
            'programme_name' => 'Summer Gala',
        ])->assertOk();

        $this->assertSame(0, $secondCommit->json('summary.created'));
        $this->assertSame(2, $secondCommit->json('summary.updated'));
        $this->assertTrue($finished->refresh()->isComplete());
        $this->assertSame('2026-06-15', $finished->due_date->toDateString());
        $this->assertSame(2, Task::query()->where('programme_id', $programmeId)->count());
    }

    public function test_staff_cannot_manage_other_department_programme(): void
    {
        $deptA = Department::factory()->create();
        $deptB = Department::factory()->create();
        $staffA = $this->createUserWithRole('staff', ['department_id' => $deptA->id]);
        $programmeB = Programme::factory()->create(['department_id' => $deptB->id]);

        Sanctum::actingAs($staffA);

        $this->patchJson("/api/v1/programmes/{$programmeB->id}", [
            'name' => 'Renamed by intruder',
        ])->assertForbidden();
    }
}
