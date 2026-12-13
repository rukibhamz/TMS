<?php

namespace App\Services\Chat;

use App\Models\Department;
use App\Models\Goal;
use App\Models\KpiSnapshot;
use App\Models\Period;
use App\Models\Programme;
use App\Models\ScorecardEntry;
use App\Models\User;
use App\Policies\GoalPolicy;
use App\Policies\KpiSnapshotPolicy;
use App\Policies\ProgrammePolicy;
use App\Services\Goals\GoalProgressService;
use App\Services\Kpi\KpiService;
use App\Services\Metrics\MetricsService;
use App\Services\Programmes\ReadinessService;
use App\Services\Settings\SystemSettingsService;
use Illuminate\Support\Carbon;

class ChatToolRegistry
{
    /** @var list<string> */
    public const INDIVIDUAL_TOOLS = [
        'get_staff_kpi',
        'get_scorecard',
        'rank_staff',
    ];

    public function __construct(
        private readonly MetricsService $metricsService,
        private readonly KpiService $kpiService,
        private readonly ReadinessService $readinessService,
        private readonly GoalProgressService $goalProgressService,
        private readonly KpiSnapshotPolicy $kpiSnapshotPolicy,
        private readonly GoalPolicy $goalPolicy,
        private readonly ProgrammePolicy $programmePolicy,
        private readonly RagService $ragService,
        private readonly SystemSettingsService $settings,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        $tools = [
            $this->tool('get_department_summary', 'Summary KPI and workload signals for a department.', [
                'department_id' => ['type' => 'integer', 'description' => 'Department ID'],
                'period_id' => ['type' => 'integer', 'description' => 'Optional period ID'],
            ], ['department_id']),
            $this->tool('get_staff_kpi', 'KPI snapshot for one staff member.', [
                'user_id' => ['type' => 'integer'],
                'period_id' => ['type' => 'integer'],
            ], ['user_id']),
            $this->tool('rank_staff', 'Rank staff in a department by a metric.', [
                'department_id' => ['type' => 'integer'],
                'metric' => ['type' => 'string', 'description' => 'kpi_score|scorecard_avg|appraisal_score'],
                'period_id' => ['type' => 'integer'],
                'order' => ['type' => 'string', 'enum' => ['asc', 'desc']],
                'limit' => ['type' => 'integer'],
            ], ['department_id', 'metric']),
            $this->tool('rank_departments', 'Rank departments by KPI score.', [
                'metric' => ['type' => 'string'],
                'period_id' => ['type' => 'integer'],
                'order' => ['type' => 'string'],
                'limit' => ['type' => 'integer'],
            ], ['metric']),
            $this->tool('compare_periods', 'Compare a metric across two periods for an entity.', [
                'entity_type' => ['type' => 'string', 'enum' => ['user', 'department', 'organization']],
                'entity_id' => ['type' => 'integer'],
                'metric' => ['type' => 'string'],
                'period_a' => ['type' => 'integer'],
                'period_b' => ['type' => 'integer'],
            ], ['entity_type', 'entity_id', 'metric', 'period_a', 'period_b']),
            $this->tool('get_kpi_drivers', 'Metric breakdown / drivers for an entity in a period.', [
                'entity_type' => ['type' => 'string', 'enum' => ['user', 'department', 'organization']],
                'entity_id' => ['type' => 'integer'],
                'period_id' => ['type' => 'integer'],
            ], ['entity_type', 'entity_id']),
            $this->tool('list_overdue_tasks', 'List overdue tasks for an entity scope.', [
                'entity_type' => ['type' => 'string', 'enum' => ['user', 'department', 'programme']],
                'entity_id' => ['type' => 'integer'],
                'period_id' => ['type' => 'integer'],
            ], ['entity_type', 'entity_id']),
            $this->tool('get_goal_progress', 'Computed progress for a goal.', [
                'goal_id' => ['type' => 'integer'],
            ], ['goal_id']),
            $this->tool('get_programme_readiness', 'Readiness snapshot for a programme.', [
                'programme_id' => ['type' => 'integer'],
            ], ['programme_id']),
            $this->tool('list_programmes_at_risk', 'Programmes below readiness target in a department.', [
                'department_id' => ['type' => 'integer'],
            ], ['department_id']),
            $this->tool('get_scorecard', 'Weekly scorecard for a user.', [
                'user_id' => ['type' => 'integer'],
                'week_ending' => ['type' => 'string', 'description' => 'YYYY-MM-DD (Friday)'],
            ], ['user_id']),
            $this->tool('search_knowledge', 'Search curated knowledge plus permission-scoped activity reports and appraisals. Does not include evidence files or dispute text.', [
                'query' => ['type' => 'string', 'description' => 'Natural language search query'],
            ], ['query']),
        ];

        return $tools;
    }

  /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(string $name, array $args, User $actor): array
    {
        return match ($name) {
            'get_department_summary' => $this->getDepartmentSummary($args, $actor),
            'get_staff_kpi' => $this->getStaffKpi($args, $actor),
            'rank_staff' => $this->rankStaff($args, $actor),
            'rank_departments' => $this->rankDepartments($args, $actor),
            'compare_periods' => $this->comparePeriods($args, $actor),
            'get_kpi_drivers' => $this->getKpiDrivers($args, $actor),
            'list_overdue_tasks' => $this->listOverdueTasks($args, $actor),
            'get_goal_progress' => $this->getGoalProgress($args, $actor),
            'get_programme_readiness' => $this->getProgrammeReadiness($args, $actor),
            'list_programmes_at_risk' => $this->listProgrammesAtRisk($args, $actor),
            'get_scorecard' => $this->getScorecard($args, $actor),
            'search_knowledge' => $this->searchKnowledge($args, $actor),
            default => ['error' => 'unknown_tool', 'message' => "Unknown tool: {$name}"],
        };
    }

    public function isIndividualTool(string $name): bool
    {
        return in_array($name, self::INDIVIDUAL_TOOLS, true);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    private function tool(string $name, string $description, array $properties, array $required): array
    {
        return [
            'name' => $name,
            'description' => $description,
            'input_schema' => [
                'type' => 'object',
                'properties' => $properties,
                'required' => $required,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getDepartmentSummary(array $args, User $actor): array
    {
        $department = Department::query()->find((int) ($args['department_id'] ?? 0));
        if ($department === null) {
            return ['error' => 'not_found', 'message' => 'Department not found.'];
        }

        if (! $this->kpiSnapshotPolicy->viewDepartment($actor, $department)) {
            return $this->forbidden('You cannot view this department.');
        }

        $period = $this->resolvePeriod($args);
        $snapshot = $this->kpiService->storeSnapshot(
            KpiSnapshot::ENTITY_DEPARTMENT,
            $department->id,
            $period,
        );

        $filters = ['department_id' => $department->id, 'period_id' => $period->id];
        $overdue = $this->metricsService->query('overdue_tasks', $filters);
        $tasksStatus = $this->metricsService->query('tasks_by_status', $filters);

        return [
            'department_id' => $department->id,
            'department_name' => $department->name,
            'period_id' => $period->id,
            'kpi_score' => number_format((float) $snapshot->score, 2, '.', ''),
            'metrics' => $snapshot->metrics,
            'overdue_tasks_count' => (int) ($overdue['meta']['count'] ?? 0),
            'tasks_by_status' => $tasksStatus,
            'dashboard_path' => '/dashboards',
            '_individual' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getStaffKpi(array $args, User $actor): array
    {
        $subject = User::query()->find((int) ($args['user_id'] ?? 0));
        if ($subject === null) {
            return ['error' => 'not_found', 'message' => 'User not found.'];
        }

        if (! $this->kpiSnapshotPolicy->viewUser($actor, $subject)) {
            return $this->forbidden('You cannot view KPI for this user.');
        }

        $period = $this->resolvePeriod($args);
        $snapshot = $this->kpiService->storeSnapshot(
            KpiSnapshot::ENTITY_USER,
            $subject->id,
            $period,
        );

        return [
            'user_id' => $subject->id,
            'user_name' => $subject->name,
            'department_id' => $subject->department_id,
            'period_id' => $period->id,
            'kpi_score' => number_format((float) $snapshot->score, 2, '.', ''),
            'metrics' => $snapshot->metrics,
            '_individual' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function rankStaff(array $args, User $actor): array
    {
        $department = Department::query()->find((int) ($args['department_id'] ?? 0));
        if ($department === null) {
            return ['error' => 'not_found', 'message' => 'Department not found.'];
        }

        if (! $this->kpiSnapshotPolicy->viewDepartment($actor, $department)) {
            return $this->forbidden('You cannot rank staff in this department.');
        }

        $period = $this->resolvePeriod($args);
        $metric = (string) ($args['metric'] ?? 'kpi_score');
        $order = strtolower((string) ($args['order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $limit = min(25, max(1, (int) ($args['limit'] ?? 5)));

        $staff = User::query()
            ->where('department_id', $department->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'staff'))
            ->get();

        $ranked = [];
        foreach ($staff as $user) {
            $snapshot = $this->kpiService->storeSnapshot(KpiSnapshot::ENTITY_USER, $user->id, $period);
            $ranked[] = [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'value' => $this->metricValueFromSnapshot($snapshot, $metric),
                'metric' => $metric,
            ];
        }

        usort($ranked, function (array $a, array $b) use ($order): int {
            $cmp = ((float) $a['value']) <=> ((float) $b['value']);

            return $order === 'desc' ? -$cmp : $cmp;
        });

        return [
            'department_id' => $department->id,
            'period_id' => $period->id,
            'metric' => $metric,
            'order' => $order,
            'rankings' => array_slice($ranked, 0, $limit),
            '_individual' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function rankDepartments(array $args, User $actor): array
    {
        if (! $this->kpiSnapshotPolicy->viewOrganization($actor)) {
            return $this->forbidden('You cannot rank departments.');
        }

        $period = $this->resolvePeriod($args);
        $metric = (string) ($args['metric'] ?? 'kpi_score');
        $order = strtolower((string) ($args['order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $limit = min(25, max(1, (int) ($args['limit'] ?? 5)));

        $ranked = [];
        foreach (Department::query()->orderBy('name')->get() as $department) {
            $snapshot = $this->kpiService->storeSnapshot(
                KpiSnapshot::ENTITY_DEPARTMENT,
                $department->id,
                $period,
            );
            $ranked[] = [
                'department_id' => $department->id,
                'department_name' => $department->name,
                'value' => $this->metricValueFromSnapshot($snapshot, $metric),
                'metric' => $metric,
            ];
        }

        usort($ranked, function (array $a, array $b) use ($order): int {
            $cmp = ((float) $a['value']) <=> ((float) $b['value']);

            return $order === 'desc' ? -$cmp : $cmp;
        });

        return [
            'period_id' => $period->id,
            'metric' => $metric,
            'order' => $order,
            'rankings' => array_slice($ranked, 0, $limit),
            '_individual' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function comparePeriods(array $args, User $actor): array
    {
        $entityType = (string) ($args['entity_type'] ?? '');
        $entityId = (int) ($args['entity_id'] ?? 0);
        $metric = (string) ($args['metric'] ?? 'kpi_score');
        $periodA = Period::query()->find((int) ($args['period_a'] ?? 0));
        $periodB = Period::query()->find((int) ($args['period_b'] ?? 0));

        if ($periodA === null || $periodB === null) {
            return ['error' => 'not_found', 'message' => 'One or both periods were not found.'];
        }

        if (! $this->canViewEntity($actor, $entityType, $entityId)) {
            return $this->forbidden('You cannot compare metrics for this entity.');
        }

        $valueA = $this->entityMetricForPeriod($entityType, $entityId, $periodA, $metric);
        $valueB = $this->entityMetricForPeriod($entityType, $entityId, $periodB, $metric);
        $delta = number_format((float) $valueB - (float) $valueA, 2, '.', '');

        return [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metric' => $metric,
            'period_a' => ['id' => $periodA->id, 'value' => $valueA],
            'period_b' => ['id' => $periodB->id, 'value' => $valueB],
            'delta' => $delta,
            '_individual' => $entityType === KpiSnapshot::ENTITY_USER,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getKpiDrivers(array $args, User $actor): array
    {
        $entityType = (string) ($args['entity_type'] ?? '');
        $entityId = (int) ($args['entity_id'] ?? 0);

        if (! $this->canViewEntity($actor, $entityType, $entityId)) {
            return $this->forbidden('You cannot view drivers for this entity.');
        }

        $period = $this->resolvePeriod($args);
        $snapshot = $this->loadOrComputeSnapshot($entityType, $entityId, $period);
        $filters = $this->entityFilters($entityType, $entityId, $period->id);

        $drivers = [
            'snapshot_metrics' => $snapshot['metrics'] ?? [],
            'kpi_score' => $snapshot['score'] ?? '0.00',
        ];

        if ($entityType === KpiSnapshot::ENTITY_USER) {
            $drivers['tasks_on_time_trend'] = $this->metricsService->query('tasks_on_time_trend', $filters);
            $drivers['operating_discipline'] = $this->metricsService->query('operating_discipline', $filters);
        } elseif ($entityType === KpiSnapshot::ENTITY_DEPARTMENT) {
            $drivers['overdue_tasks'] = $this->metricsService->query('overdue_tasks', $filters);
            $drivers['programme_overdue_items'] = $this->metricsService->query('programme_overdue_items', $filters);
        }

        return array_merge([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'period_id' => $period->id,
            'drivers' => $drivers,
            '_individual' => $entityType === KpiSnapshot::ENTITY_USER,
        ]);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listOverdueTasks(array $args, User $actor): array
    {
        $entityType = (string) ($args['entity_type'] ?? '');
        $entityId = (int) ($args['entity_id'] ?? 0);

        if ($entityType === 'programme') {
            $programme = Programme::query()->find($entityId);
            if ($programme === null) {
                return ['error' => 'not_found', 'message' => 'Programme not found.'];
            }
            if (! $this->programmePolicy->view($actor, $programme)) {
                return $this->forbidden('You cannot list tasks for this programme.');
            }
            $filters = ['programme_id' => $programme->id];
        } elseif ($entityType === 'user') {
            $subject = User::query()->find($entityId);
            if ($subject === null) {
                return ['error' => 'not_found', 'message' => 'User not found.'];
            }
            if (! $this->kpiSnapshotPolicy->viewUser($actor, $subject)) {
                return $this->forbidden('You cannot list tasks for this user.');
            }
            $filters = ['user_id' => $subject->id];
        } elseif ($entityType === 'department') {
            $department = Department::query()->find($entityId);
            if ($department === null) {
                return ['error' => 'not_found', 'message' => 'Department not found.'];
            }
            if (! $this->kpiSnapshotPolicy->viewDepartment($actor, $department)) {
                return $this->forbidden('You cannot list tasks for this department.');
            }
            $filters = ['department_id' => $department->id];
        } else {
            return ['error' => 'invalid', 'message' => 'entity_type must be user, department, or programme.'];
        }

        if (isset($args['period_id'])) {
            $filters['period_id'] = (int) $args['period_id'];
        }

        $result = $this->metricsService->query('overdue_tasks', $filters);

        return [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'tasks' => $result['rows'] ?? [],
            'count' => (int) ($result['meta']['count'] ?? 0),
            '_individual' => $entityType === 'user',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getGoalProgress(array $args, User $actor): array
    {
        $goal = Goal::query()->find((int) ($args['goal_id'] ?? 0));
        if ($goal === null) {
            return ['error' => 'not_found', 'message' => 'Goal not found.'];
        }

        if (! $this->goalPolicy->view($actor, $goal)) {
            return $this->forbidden('You cannot view this goal.');
        }

        $progress = $this->goalProgressService->progressFor($goal);

        return [
            'goal_id' => $goal->id,
            'title' => $goal->title,
            'level' => $goal->level,
            'period_id' => $goal->period_id,
            'progress' => $progress,
            'status' => $goal->status,
            'dashboard_path' => '/goals/'.$goal->id,
            '_individual' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getProgrammeReadiness(array $args, User $actor): array
    {
        $programme = Programme::query()->find((int) ($args['programme_id'] ?? 0));
        if ($programme === null) {
            return ['error' => 'not_found', 'message' => 'Programme not found.'];
        }

        if (! $this->programmePolicy->view($actor, $programme)) {
            return $this->forbidden('You cannot view this programme.');
        }

        $readiness = $this->readinessService->forProgramme($programme);

        return array_merge($readiness, [
            'programme_name' => $programme->name,
            'department_id' => $programme->department_id,
            'dashboard_path' => '/programmes/'.$programme->id,
            '_individual' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listProgrammesAtRisk(array $args, User $actor): array
    {
        $department = Department::query()->find((int) ($args['department_id'] ?? 0));
        if ($department === null) {
            return ['error' => 'not_found', 'message' => 'Department not found.'];
        }

        if (! $this->kpiSnapshotPolicy->viewDepartment($actor, $department)) {
            return $this->forbidden('You cannot view programmes for this department.');
        }

        $atRisk = [];
        $programmes = Programme::query()
            ->where('department_id', $department->id)
            ->whereIn('status', [Programme::STATUS_PLANNED, Programme::STATUS_ACTIVE])
            ->get();

        foreach ($programmes as $programme) {
            $readiness = $this->readinessService->forProgramme($programme);
            if (in_array($readiness['rag'], [ReadinessService::RAG_RED, ReadinessService::RAG_AMBER], true)) {
                $atRisk[] = array_merge($readiness, [
                    'programme_name' => $programme->name,
                ]);
            }
        }

        return [
            'department_id' => $department->id,
            'count' => count($atRisk),
            'programmes' => $atRisk,
            'dashboard_path' => '/programmes',
            '_individual' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getScorecard(array $args, User $actor): array
    {
        $subject = User::query()->find((int) ($args['user_id'] ?? 0));
        if ($subject === null) {
            return ['error' => 'not_found', 'message' => 'User not found.'];
        }

        if (! $this->kpiSnapshotPolicy->viewUser($actor, $subject)) {
            return $this->forbidden('You cannot view this scorecard.');
        }

        $weekEnding = isset($args['week_ending'])
            ? Carbon::parse((string) $args['week_ending'])->startOfDay()
            : Carbon::now()->startOfDay();
        // Carbon week day: Friday = 5 (avoid referencing UnitValue through Carbon child).
        if ($weekEnding->dayOfWeek !== 5) {
            $weekEnding = $weekEnding->previous(5);
        }

        $entry = ScorecardEntry::query()
            ->where('user_id', $subject->id)
            ->whereDate('week_ending', $weekEnding->toDateString())
            ->first();

        if ($entry === null) {
            return [
                'user_id' => $subject->id,
                'user_name' => $subject->name,
                'week_ending' => $weekEnding->toDateString(),
                'score' => null,
                'rag' => null,
                'message' => 'No scorecard entry for this week.',
                '_individual' => true,
            ];
        }

        return [
            'user_id' => $subject->id,
            'user_name' => $subject->name,
            'week_ending' => $entry->week_ending->toDateString(),
            'score' => number_format((float) $entry->score, 2, '.', ''),
            'rag' => $entry->rag,
            'measure_values' => $this->sanitizeScorecardValues($entry->values),
            '_individual' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function resolvePeriod(array $args): Period
    {
        if (isset($args['period_id'])) {
            return Period::query()->findOrFail((int) $args['period_id']);
        }

        $period = Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->orderByDesc('starts_on')
            ->first();

        if ($period === null) {
            return Period::query()->orderByDesc('starts_on')->firstOrFail();
        }

        return $period;
    }

    private function canViewEntity(User $actor, string $entityType, int $entityId): bool
    {
        return match ($entityType) {
            KpiSnapshot::ENTITY_USER => ($subject = User::query()->find($entityId)) !== null
                && $this->kpiSnapshotPolicy->viewUser($actor, $subject),
            KpiSnapshot::ENTITY_DEPARTMENT => ($department = Department::query()->find($entityId)) !== null
                && $this->kpiSnapshotPolicy->viewDepartment($actor, $department),
            KpiSnapshot::ENTITY_ORGANIZATION => $this->kpiSnapshotPolicy->viewOrganization($actor),
            default => false,
        };
    }

  /**
     * @return array{score: string, metrics: array<string, mixed>}
     */
    private function loadOrComputeSnapshot(string $entityType, int $entityId, Period $period): array
    {
        $snapshot = $this->kpiService->storeSnapshot($entityType, $entityId, $period);

        return [
            'score' => number_format((float) $snapshot->score, 2, '.', ''),
            'metrics' => $snapshot->metrics,
        ];
    }

    private function entityMetricForPeriod(string $entityType, int $entityId, Period $period, string $metric): string
    {
        $snapshot = $this->kpiService->storeSnapshot($entityType, $entityId, $period);

        return $this->metricValueFromSnapshot($snapshot, $metric);
    }

    private function metricValueFromSnapshot(KpiSnapshot $snapshot, string $metric): string
    {
        if ($metric === 'kpi_score' || $metric === 'kpi') {
            return number_format((float) $snapshot->score, 2, '.', '');
        }

        $metrics = $snapshot->metrics ?? [];
        if (isset($metrics[$metric])) {
            return number_format((float) $metrics[$metric], 2, '.', '');
        }

        return number_format((float) $snapshot->score, 2, '.', '');
    }

    /**
     * @return array<string, mixed>
     */
    private function entityFilters(string $entityType, int $entityId, int $periodId): array
    {
        $filters = ['period_id' => $periodId];

        return match ($entityType) {
            KpiSnapshot::ENTITY_USER => array_merge($filters, ['user_id' => $entityId]),
            KpiSnapshot::ENTITY_DEPARTMENT => array_merge($filters, ['department_id' => $entityId]),
            default => $filters,
        };
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitizeScorecardValues(array $values): array
    {
        $sanitized = [];
        foreach ($values as $key => $row) {
            if (! is_array($row)) {
                continue;
            }
            $sanitized[$key] = [
                'measure_id' => $row['measure_id'] ?? null,
                'name' => $row['name'] ?? null,
                'value' => $row['value'] ?? null,
                'metric_key' => $row['metric_key'] ?? null,
            ];
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function searchKnowledge(array $args, User $actor): array
    {
        if (! $actor->hasAnyRole(['hod', 'executive', 'hr', 'admin'])) {
            return $this->forbidden('You cannot search the knowledge base.');
        }

        $rag = $this->settings->ragConfig();
        if (! $rag['enabled']) {
            return ['error' => 'disabled', 'message' => 'Knowledge search is disabled.', 'hits' => []];
        }

        $query = trim((string) ($args['query'] ?? ''));
        if ($query === '') {
            return ['error' => 'invalid', 'message' => 'query is required.', 'hits' => []];
        }

        $hits = $this->ragService->retrieveForActor($actor, $query, $rag['top_k']);

        return [
            'query' => $query,
            'hit_count' => count($hits),
            'hits' => array_map(fn (array $hit): array => [
                'document_id' => $hit['document_id'],
                'title' => $hit['title'],
                'source' => $hit['source'] ?? 'knowledge',
                'excerpt' => mb_substr($hit['content'], 0, 500),
                'score' => round($hit['score'], 4),
            ], $hits),
            '_individual' => collect($hits)->contains(fn (array $hit): bool => (bool) ($hit['individual'] ?? false)),
        ];
    }

    /**
     * @return array{error: string, message: string}
     */
    private function forbidden(string $message): array
    {
        return ['error' => 'forbidden', 'message' => $message];
    }
}