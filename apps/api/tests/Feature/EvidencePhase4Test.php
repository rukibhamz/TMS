<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Evidence;
use App\Models\Goal;
use App\Models\Period;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class EvidencePhase4Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_staff_upload_hod_verify_download_and_staff_cannot_verify(): void
    {
        Storage::fake('local');

        $department = Department::factory()->create();
        $period = Period::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $otherStaff = $this->createUserWithRole('staff', ['department_id' => $department->id]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        $goal = Goal::factory()->create([
            'period_id' => $period->id,
            'department_id' => $department->id,
            'owner_user_id' => $staff->id,
        ]);

        $task = Task::factory()->create([
            'goal_id' => $goal->id,
            'assignee_id' => $staff->id,
            'created_by' => $staff->id,
        ]);

        Sanctum::actingAs($staff);

        $upload = $this->post('/api/v1/evidence', [
            'attachable_type' => 'task',
            'attachable_id' => $task->id,
            'note' => 'Completion proof',
            'file' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        ])->assertCreated();

        $evidenceId = $upload->json('data.id');
        $this->assertSame(Evidence::STATUS_PENDING, $upload->json('data.status'));

        Sanctum::actingAs($hod);

        $this->postJson("/api/v1/evidence/{$evidenceId}/verify")
            ->assertOk()
            ->assertJsonPath('data.status', Evidence::STATUS_VERIFIED);

        $this->getJson("/api/v1/evidence/{$evidenceId}/download-url")
            ->assertOk()
            ->assertJsonStructure(['url']);

        $inline = $this->getJson("/api/v1/evidence/{$evidenceId}/download-url?inline=1")
            ->assertOk()
            ->assertJsonPath('inline', true)
            ->assertJsonPath('mime_type', 'application/pdf')
            ->assertJsonStructure(['url', 'mime_type', 'file_name']);

        $previewUrl = parse_url((string) $inline->json('url'), PHP_URL_PATH)
            .'?'.parse_url((string) $inline->json('url'), PHP_URL_QUERY);

        $preview = $this->get($previewUrl)->assertOk();
        $disposition = strtolower((string) $preview->headers->get('content-disposition'));
        $this->assertStringContainsString('inline', $disposition);

        Sanctum::actingAs($otherStaff);

        $this->postJson("/api/v1/evidence/{$evidenceId}/verify")
            ->assertForbidden();
    }
}