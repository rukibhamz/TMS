<?php

namespace Tests\Feature;

use App\Models\KnowledgeDocument;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class IntegrationsAdminTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_staff_cannot_view_integration_settings(): void
    {
        $staff = $this->createUserWithRole('staff');
        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/integrations/microsoft')->assertForbidden();
        $this->getJson('/api/v1/integrations/llm')->assertForbidden();
        $this->getJson('/api/v1/knowledge-documents')->assertForbidden();
    }

    public function test_admin_can_save_microsoft_and_llm_settings_with_masked_secrets(): void
    {
        $admin = $this->createUserWithRole('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/integrations/microsoft', [
            'enabled' => true,
            'client_id' => 'app-client-id',
            'client_secret' => 'super-secret-value',
            'tenant_id' => 'tenant-123',
            'redirect_uri' => 'http://localhost:8000/auth/microsoft/callback',
        ])->assertOk()
            ->assertJsonPath('data.client_id', 'app-client-id')
            ->assertJsonPath('data.client_secret_configured', true)
            ->assertJsonPath('data.client_secret', '••••••••');

        $this->assertDatabaseHas('system_settings', [
            'group' => SystemSetting::GROUP_MICROSOFT_SSO,
            'key' => 'client_id',
        ]);

        $this->putJson('/api/v1/integrations/llm', [
            'provider' => 'openai_compatible',
            'api_key' => 'sk-test-key',
            'base_url' => 'https://example.test/v1',
            'model' => 'gpt-test',
            'embedding_model' => 'embed-test',
        ])->assertOk()
            ->assertJsonPath('data.provider', 'openai_compatible')
            ->assertJsonPath('data.api_key_configured', true)
            ->assertJsonPath('data.model', 'gpt-test');

        // Blank secret keeps existing value
        $this->putJson('/api/v1/integrations/llm', [
            'provider' => 'openai_compatible',
            'base_url' => 'https://example.test/v1',
            'model' => 'gpt-test-2',
            'embedding_model' => 'embed-test',
        ])->assertOk()
            ->assertJsonPath('data.model', 'gpt-test-2')
            ->assertJsonPath('data.api_key_configured', true);
    }

    public function test_admin_can_index_knowledge_and_chat_retrieves_it(): void
    {
        config(['services.anthropic.api_key' => null]);

        $admin = $this->createUserWithRole('admin', [
            'department_id' => null,
        ]);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/integrations/rag', [
            'enabled' => true,
            'auto_inject' => true,
            'top_k' => 3,
        ])->assertOk();

        $this->postJson('/api/v1/knowledge-documents', [
            'title' => 'Extension policy',
            'body' => 'Staff may request due date extensions only through the approved extension workflow. Baseline due dates are immutable.',
            'source_type' => 'manual',
        ])->assertSuccessful();

        $this->assertDatabaseHas('knowledge_documents', [
            'title' => 'Extension policy',
            'status' => KnowledgeDocument::STATUS_READY,
        ]);
        $this->assertGreaterThan(0, KnowledgeDocument::query()->first()?->chunk_count);

        $hod = $this->createUserWithRole('hod');
        Sanctum::actingAs($hod);

        $response = $this->postJson('/api/v1/chat', [
            'message' => 'What is our policy for due date extensions?',
        ])->assertOk();

        $answer = (string) $response->json('data.answer');
        $this->assertStringContainsString('extension', strtolower($answer));
        $this->assertNotEmpty($response->json('data.knowledge_hits'));
    }

    public function test_rag_includes_permissioned_activity_reports(): void
    {
        config(['services.anthropic.api_key' => null]);

        $department = \App\Models\Department::factory()->create();
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        \App\Models\ActivityReport::factory()->create([
            'user_id' => $staff->id,
            'generated_by' => $hod->id,
            'range_type' => 'weekly',
            'summary' => [
                'narrative' => 'Weekly activity report shows three tasks completed on time.',
                'totals' => ['tasks_completed' => 3, 'tasks_late' => 0],
            ],
        ]);

        Sanctum::actingAs($hod);

        $response = $this->postJson('/api/v1/chat', [
            'message' => 'Summarise the weekly activity report for my team',
        ])->assertOk();

        $hits = $response->json('data.knowledge_hits') ?? [];
        $this->assertNotEmpty($hits);
        $this->assertTrue(collect($hits)->contains(fn ($hit) => ($hit['source'] ?? null) === 'report'));
    }
}
