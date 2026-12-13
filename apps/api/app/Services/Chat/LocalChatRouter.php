<?php

namespace App\Services\Chat;

use App\Models\User;

class LocalChatRouter
{
    /**
     * @return list<array{name: string, arguments: array<string, mixed>}>
     */
    public function route(User $actor, string $message): array
    {
        $normalized = strtolower($message);
        $userId = $this->extractInt($message, '/user[_\s#]?id\s*[:=]?\s*(\d+)/i')
            ?? $this->extractInt($message, '/user\s+(\d+)/i')
            ?? $this->extractInt($message, '/#(\d+)/');

        $departmentId = $this->extractInt($message, '/department[_\s#]?id\s*[:=]?\s*(\d+)/i')
            ?? $this->extractInt($message, '/department\s+(\d+)/i');

        if ($departmentId === null && $actor->department_id !== null
            && (str_contains($normalized, 'my department') || str_contains($normalized, 'our department')
                || str_contains($normalized, 'department summary'))) {
            $departmentId = (int) $actor->department_id;
        }

        if ($userId !== null && (str_contains($normalized, 'kpi') || str_contains($normalized, 'performance'))) {
            return [['name' => 'get_staff_kpi', 'arguments' => ['user_id' => $userId]]];
        }

        if ($userId !== null && str_contains($normalized, 'scorecard')) {
            return [['name' => 'get_scorecard', 'arguments' => ['user_id' => $userId]]];
        }

        if (
            (str_contains($normalized, 'rank') && str_contains($normalized, 'department'))
            || (str_contains($normalized, 'top') && str_contains($normalized, 'department') && ! str_contains($normalized, 'my department') && ! str_contains($normalized, 'our department'))
            || (str_contains($normalized, 'bottom') && str_contains($normalized, 'department') && ! str_contains($normalized, 'my department'))
        ) {
            return [[
                'name' => 'rank_departments',
                'arguments' => [
                    'metric' => 'kpi_score',
                    'order' => str_contains($normalized, 'bottom') ? 'asc' : 'desc',
                    'limit' => 5,
                ],
            ]];
        }

        if ((str_contains($normalized, 'top') || str_contains($normalized, 'bottom') || str_contains($normalized, 'rank'))
            && $departmentId !== null) {
            return [[
                'name' => 'rank_staff',
                'arguments' => [
                    'department_id' => $departmentId,
                    'metric' => 'kpi_score',
                    'order' => str_contains($normalized, 'bottom') ? 'asc' : 'desc',
                    'limit' => 5,
                ],
            ]];
        }

        if (str_contains($normalized, 'overdue')) {
            if ($departmentId !== null) {
                return [['name' => 'list_overdue_tasks', 'arguments' => [
                    'entity_type' => 'department',
                    'entity_id' => $departmentId,
                ]]];
            }

            if ($userId !== null) {
                return [['name' => 'list_overdue_tasks', 'arguments' => [
                    'entity_type' => 'user',
                    'entity_id' => $userId,
                ]]];
            }
        }

        $programmeId = $this->extractInt($message, '/programme[_\s#]?id\s*[:=]?\s*(\d+)/i');
        if ($programmeId !== null && str_contains($normalized, 'readiness')) {
            return [['name' => 'get_programme_readiness', 'arguments' => ['programme_id' => $programmeId]]];
        }

        if ($departmentId !== null && (str_contains($normalized, 'at risk') || str_contains($normalized, 'programmes'))) {
            return [['name' => 'list_programmes_at_risk', 'arguments' => ['department_id' => $departmentId]]];
        }

        $goalId = $this->extractInt($message, '/goal[_\s#]?id\s*[:=]?\s*(\d+)/i');
        if ($goalId !== null || str_contains($normalized, 'goal progress')) {
            if ($goalId !== null) {
                return [['name' => 'get_goal_progress', 'arguments' => ['goal_id' => $goalId]]];
            }
        }

        if (
            str_contains($normalized, 'policy')
            || str_contains($normalized, 'knowledge')
            || str_contains($normalized, 'how do we')
            || str_contains($normalized, 'process for')
            || str_contains($normalized, 'what is our')
            || str_contains($normalized, 'activity report')
            || str_contains($normalized, 'appraisal')
            || str_contains($normalized, 'performance review')
        ) {
            return [['name' => 'search_knowledge', 'arguments' => ['query' => $message]]];
        }

        if ($departmentId !== null) {
            return [['name' => 'get_department_summary', 'arguments' => ['department_id' => $departmentId]]];
        }

        if (str_contains($normalized, 'kpi') && $userId !== null) {
            return [['name' => 'get_staff_kpi', 'arguments' => ['user_id' => $userId]]];
        }

        return [[
            'name' => 'get_department_summary',
            'arguments' => [
                'department_id' => $actor->department_id ?? 0,
            ],
        ]];
    }

    /**
     * @param  list<array{name: string, arguments: array<string, mixed>, result?: array<string, mixed>}>  $executed
     */
    public function formatAnswer(string $question, array $executed): string
    {
        if ($executed === []) {
            return 'I could not map that question to an permitted analytics tool. Try asking for a department summary, overdue tasks, or rankings.';
        }

        $sections = ["### Answer\n"];
        $sections[] = '_Explainer only — figures from TMS tools; not HR advice._';
        $sections[] = "\n**Question:** {$question}";

        foreach ($executed as $row) {
            $name = $row['name'];
            $result = $row['result'] ?? [];
            $sections[] = "\n**Tool:** `{$name}`";

            if (($result['error'] ?? null) === 'forbidden') {
                $sections[] = '- **Access:** '.($result['message'] ?? 'Forbidden');

                continue;
            }

            if (isset($result['error'])) {
                $sections[] = '- **Error:** '.($result['message'] ?? (string) $result['error']);

                continue;
            }

            $sections[] = '- **Data:**';
            $sections[] = '```json';
            $sections[] = json_encode($this->trimForDisplay($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $sections[] = '```';
        }

        return implode("\n", $sections);
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function trimForDisplay(array $result): array
    {
        unset($result['_individual']);
        if (isset($result['tasks']) && is_array($result['tasks']) && count($result['tasks']) > 10) {
            $result['tasks'] = array_slice($result['tasks'], 0, 10);
            $result['tasks_truncated'] = true;
        }

        return $result;
    }

    private function extractInt(string $message, string $pattern): ?int
    {
        if (preg_match($pattern, $message, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }
}