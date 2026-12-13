<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Period;
use App\Services\Chat\LocalChatRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ChatEvaluationSetTest extends TestCase
{
    use CreatesUsersWithRoles;
    use RefreshDatabase;

    public function test_evaluation_set_has_at_least_thirty_questions(): void
    {
        $path = base_path('tests/Fixtures/chat_evaluation_questions.json');
        $this->assertFileExists($path);

        /** @var list<array{id: int, role: string, question: string, expected_tools: list<string>}> $questions */
        $questions = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $this->assertGreaterThanOrEqual(30, count($questions));

        foreach ($questions as $row) {
            $this->assertNotSame('', trim($row['question'] ?? ''));
            $this->assertNotEmpty($row['expected_tools'] ?? []);
            $this->assertContains($row['role'], ['hod', 'executive', 'hr', 'admin']);
        }
    }

    public function test_local_router_matches_sample_evaluation_questions(): void
    {
        config(['services.anthropic.api_key' => null]);

        $department = Department::factory()->create();
        Period::factory()->create(['status' => Period::STATUS_OPEN]);
        $hod = $this->createUserWithRole('hod', ['department_id' => $department->id]);

        $router = app(LocalChatRouter::class);
        $path = base_path('tests/Fixtures/chat_evaluation_questions.json');
        /** @var list<array{id: int, role: string, question: string, expected_tools: list<string>}> $questions */
        $questions = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $samples = array_values(array_filter(
            $questions,
            fn (array $row): bool => in_array($row['id'], [1, 2, 4, 6, 21], true),
        ));

        foreach ($samples as $row) {
            $planned = $router->route($hod, $row['question']);
            $names = array_column($planned, 'name');
            $overlap = array_intersect($names, $row['expected_tools']);
            $this->assertNotEmpty(
                $overlap,
                "Question #{$row['id']} expected one of [".implode(', ', $row['expected_tools']).'] got ['.implode(', ', $names).']',
            );
        }
    }
}
