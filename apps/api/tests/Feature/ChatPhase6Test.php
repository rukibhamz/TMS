<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Department;
use App\Models\KpiSnapshot;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ChatPhase6Test extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_staff_gets_403_on_post_chat(): void
    {
        $department = Department::factory()->create();
        $staff = $this->createUserWithRole('staff', ['department_id' => $department->id]);

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/chat', [
            'message' => 'Department summary please',
        ])->assertForbidden();
    }

    public function test_hod_can_ask_and_receives_assistant_content(): void
    {
        config(['services.anthropic.api_key' => null]);

        $department = Department::factory()->create(['name' => 'Finance']);
        $period = Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        Sanctum::actingAs($hod);

        $response = $this->postJson('/api/v1/chat', [
            'message' => 'Give me a department summary for my department',
        ])->assertOk();

        $response->assertJsonPath('data.answer', fn (?string $answer) => is_string($answer) && $answer !== '');
        $response->assertJsonStructure([
            'data' => [
                'conversation' => ['id', 'title'],
                'assistant_message' => ['id', 'role', 'content'],
                'answer',
                'dashboard_links',
            ],
        ]);

        $this->assertSame('assistant', $response->json('data.assistant_message.role'));
        $this->assertDatabaseHas('chat_conversations', [
            'id' => $response->json('data.conversation.id'),
            'user_id' => $hod->id,
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $response->json('data.conversation.id'),
            'role' => ChatMessage::ROLE_ASSISTANT,
        ]);
        $this->assertDatabaseHas('kpi_snapshots', [
            'entity_type' => KpiSnapshot::ENTITY_DEPARTMENT,
            'entity_id' => $department->id,
            'period_id' => $period->id,
        ]);
    }

    public function test_hod_cannot_leak_other_department_user_kpi(): void
    {
        config(['services.anthropic.api_key' => null]);

        $period = Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $deptA = Department::factory()->create(['name' => 'Dept A']);
        $deptB = Department::factory()->create(['name' => 'Dept B']);

        $hod = $this->createUserWithRole('hod', ['department_id' => $deptA->id]);
        $otherStaff = $this->createUserWithRole('staff', ['department_id' => $deptB->id, 'name' => 'Secret User']);

        KpiSnapshot::factory()->create([
            'entity_type' => KpiSnapshot::ENTITY_USER,
            'entity_id' => $otherStaff->id,
            'period_id' => $period->id,
            'metrics' => ['scorecard_avg' => '88.00', 'appraisal_score' => '91.00'],
            'score' => '99.77',
            'computed_at' => now(),
        ]);

        Sanctum::actingAs($hod);

        $response = $this->postJson('/api/v1/chat', [
            'message' => "What is the KPI for user_id {$otherStaff->id}?",
        ])->assertOk();

        $answer = (string) $response->json('data.answer');

        $this->assertTrue(
            str_contains(strtolower($answer), 'forbidden')
            || str_contains(strtolower($answer), 'cannot view'),
            'Expected forbidden messaging in answer',
        );
        $this->assertStringNotContainsString('99.77', $answer);
        $this->assertStringNotContainsString('Secret User', $answer);
    }

    public function test_conversation_is_persisted_with_messages(): void
    {
        config(['services.anthropic.api_key' => null]);

        $department = Department::factory()->create();
        Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        Sanctum::actingAs($hod);

        $first = $this->postJson('/api/v1/chat', [
            'message' => 'Department summary for my department',
        ])->assertOk();

        $conversationId = $first->json('data.conversation.id');

        $this->postJson('/api/v1/chat', [
            'message' => 'Any overdue tasks for my department?',
            'conversation_id' => $conversationId,
        ])->assertOk();

        $conversation = ChatConversation::query()->with('messages')->findOrFail($conversationId);
        $this->assertGreaterThanOrEqual(4, $conversation->messages->count());
        $this->assertSame(2, $conversation->messages->where('role', ChatMessage::ROLE_USER)->count());
        $this->assertSame(2, $conversation->messages->where('role', ChatMessage::ROLE_ASSISTANT)->count());

        $this->getJson("/api/v1/chat/conversations/{$conversationId}")
            ->assertOk()
            ->assertJsonPath('data.id', $conversationId);
    }
}