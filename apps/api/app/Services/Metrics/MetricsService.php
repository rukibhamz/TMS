<?php

namespace App\Services\Metrics;

use App\Models\Commitment;
use App\Models\Department;
use App\Models\Evidence;
use App\Models\Goal;
use App\Models\KpiSnapshot;
use App\Models\Period;
use App\Models\Programme;
use App\Models\Review;
use App\Models\Risk;
use App\Models\RoutineCheck;
use App\Models\ScorecardEntry;
use App\Models\Task;
use App\Models\User;
use App\Services\Goals\GoalProgressService;
use App\Services\Kpi\KpiService;
use App\Services\Programmes\ReadinessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class MetricsService
{
    public function __construct(
        private readonly ReadinessService $readinessService,
        private readonly KpiService $kpiService,
        private readonly GoalProgressService $goalProgress,
    ) {}

    /**
     * Apply the same user scope to interactive charts, exports and saved widgets.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function queryFor(User $actor, string $metricKey, array $filters): array
    {
        if (! $actor->hasAnyRole(['admin', 'hr', 'executive'])) {
            abort_if($metricKey === 'kpi_organization', 403);
            $department = $actor->department_id;
            $manager = $actor->hasRole('hod') && $department !== null;
            abort_if($metricKey === 'kpi_department' && ! $manager, 403);
            $personal = in_array($metricKey, [
                'tasks_by_status', 'tasks_on_time_trend', 'overdue_tasks', 'evidence_by_status',
                'scorecard_weekly_trend', 'kpi_user', 'goal_progress',
            ], true);

            abort_if(isset($filters['department_id']) && (int) $filters['department_id'] !== $department, 403);
            abort_if(! $personal && $department === null, 403);
            if (isset($filters['user_id']) && (int) $filters['user_id'] !== $actor->id) {
                abort_unless($manager && User::query()->whereKey((int) $filters['user_id'])
                    ->where('department_id', $department)->exists(), 403);
            }
            if (isset($filters['programme_id'])) {
                abort_unless($department && Programme::query()->whereKey((int) $filters['programme_id'])
                    ->where('department_id', $department)->exists(), 403);
            }
            if ($manager || ! $personal) {
                $filters['department_id'] = $department;
            } else {
                $filters['user_id'] = $actor->id;
            }
        }

        return $this->query($metricKey, $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function query(string $metricKey, array $filters = []): array
    {
        $asOf = Carbon::now();
        $payload = match ($metricKey) {
            'programmes_inside_days' => $this->programmesInsideDays($filters, $asOf),
            'programme_overdue_items' => $this->programmeOverdueItems($filters, $asOf),
            'programme_to_verify' => $this->programmeToVerify($filters, $asOf),
            'open_red_risks' => $this->openRedRisks($filters, $asOf),
            'commitments_overdue' => $this->commitmentsOverdue($filters, $asOf),
            'reviews_overdue' => $this->reviewsOverdue($filters, $asOf),
            'reviews_due_30' => $this->reviewsDue30($filters, $asOf),
            'programme_readiness_table' => $this->programmeReadinessTable($filters, $asOf),
            'operating_discipline' => $this->operatingDiscipline($filters, $asOf),
            'tasks_by_status' => $this->tasksByStatus($filters, $asOf),
            'goal_progress' => $this->goalsByLevel($filters),
            'tasks_on_time_trend' => $this->tasksOnTimeTrend($filters, $asOf),
            'evidence_by_status' => $this->evidenceByStatus($filters, $asOf),
            'risks_by_rating' => $this->risksByRating($filters, $asOf),
            'routine_completion_rate' => $this->routineCompletionRate($filters, $asOf),
            'scorecard_weekly_trend' => $this->scorecardWeeklyTrend($filters, $asOf),
            'kpi_user' => $this->kpiUser($filters, $asOf),
            'kpi_department' => $this->kpiDepartment($filters, $asOf),
            'kpi_organization' => $this->kpiOrganization($filters, $asOf),
            'overdue_tasks' => $this->overdueTasks($filters, $asOf),
            default => throw new InvalidArgumentException("Unknown metric_key: {$metricKey}"),
        };

        return array_merge([
            'metric_key' => $metricKey,
            'as_of' => $asOf->toIso8601String(),
        ], $payload);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function programmesInsideDays(array $filters, Carbon $asOf): array
    {
        $days = (int) ($filters['days'] ?? 90);
        $programmes = $this->scopedProgrammes($filters);

        $count = $programmes->filter(function (Programme $programme) use ($asOf, $days): bool {
            if ($programme->start_date === null || $programme->date_status !== Programme::DATE_SET) {
                return false;
            }

            $daysToGo = (int) $asOf->copy()->startOfDay()->diffInDays($programme->start_date, false);

            return abs($daysToGo) <= $days;
        })->count();

        return [
            'type' => 'scalar',
            'value' => (string) $count,
            'meta' => ['days' => $days],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function programmeOverdueItems(array $filters, Carbon $asOf): array
    {
        $total = $this->sumReadinessField($filters, $asOf, 'overdue');

        return [
            'type' => 'scalar',
            'value' => (string) $total,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function programmeToVerify(array $filters, Carbon $asOf): array
    {
        $total = $this->sumReadinessField($filters, $asOf, 'to_verify');

        return [
            'type' => 'scalar',
            'value' => (string) $total,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function openRedRisks(array $filters, Carbon $asOf): array
    {
        $count = $this->scopedRisksQuery($filters)
            ->where('rating', Risk::RATING_RED)
            ->whereIn('status', [Risk::STATUS_OPEN, Risk::STATUS_MITIGATING])
            ->count();

        return [
            'type' => 'scalar',
            'value' => (string) $count,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function commitmentsOverdue(array $filters, Carbon $asOf): array
    {
        $count = $this->scopedCommitmentsQuery($filters)
            ->whereIn('status', [Commitment::STATUS_OPEN, Commitment::STATUS_IN_PROGRESS])
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', $asOf->toDateString())
            ->count();

        return [
            'type' => 'scalar',
            'value' => (string) $count,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function reviewsOverdue(array $filters, Carbon $asOf): array
    {
        $count = $this->scopedReviewsQuery($filters)
            ->where('status', Review::STATUS_SCHEDULED)
            ->whereDate('due_date', '<', $asOf->toDateString())
            ->count();

        return [
            'type' => 'scalar',
            'value' => (string) $count,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function reviewsDue30(array $filters, Carbon $asOf): array
    {
        $end = $asOf->copy()->addDays(30);
        $count = $this->scopedReviewsQuery($filters)
            ->where('status', Review::STATUS_SCHEDULED)
            ->whereBetween('due_date', [$asOf->toDateString(), $end->toDateString()])
            ->count();

        return [
            'type' => 'scalar',
            'value' => (string) $count,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function programmeReadinessTable(array $filters, Carbon $asOf): array
    {
        $programmes = $this->scopedProgrammes($filters);
        $rows = [];

        foreach ($programmes as $programme) {
            $readiness = $this->readinessService->forProgramme($programme, $asOf);
            $rows[] = [
                'programme_id' => $programme->id,
                'programme_name' => $programme->name,
                'days_to_go' => $readiness['days_to_go'],
                'readiness_pct' => $readiness['readiness_pct'],
                'target_pct' => $readiness['target_pct'],
                'rag' => $readiness['rag'],
                'overdue' => $readiness['overdue'],
                'to_verify' => $readiness['to_verify'],
            ];
        }

        return [
            'type' => 'table',
            'columns' => [
                'programme_id',
                'programme_name',
                'days_to_go',
                'readiness_pct',
                'target_pct',
                'rag',
                'overdue',
                'to_verify',
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function operatingDiscipline(array $filters, Carbon $asOf): array
    {
        $departmentId = $this->resolveDepartmentId($filters);
        $period = $this->resolvePeriod($filters);

        $scorecardAvg = '0.00';
        if ($departmentId !== null) {
            $avg = ScorecardEntry::query()
                ->whereHas('user', fn ($q) => $q->where('department_id', $departmentId))
                ->whereBetween('week_ending', [
                    $period->starts_on?->toDateString(),
                    $period->ends_on?->toDateString(),
                ])
                ->avg('score');
            $scorecardAvg = $avg !== null
                ? number_format((float) $avg, 2, '.', '')
                : '0.00';
        }

        $routineRate = $this->departmentRoutineRate($departmentId, $period);

        $incompleteRisks = 0;
        if ($departmentId !== null) {
            $riskFilters = array_merge($filters, ['department_id' => $departmentId]);
            foreach ($this->scopedRisksQuery($riskFilters)
                ->whereIn('status', [Risk::STATUS_OPEN, Risk::STATUS_MITIGATING])
                ->get() as $risk) {
                if ($risk instanceof Risk && $risk->isIncomplete()) {
                    $incompleteRisks++;
                }
            }
        }

        return [
            'type' => 'table',
            'columns' => ['metric', 'actual', 'target'],
            'rows' => [
                ['metric' => 'scorecard_avg', 'actual' => $scorecardAvg, 'target' => '90.00'],
                ['metric' => 'routine_completion_rate', 'actual' => $routineRate, 'target' => '100.00'],
                ['metric' => 'incomplete_red_amber_risks', 'actual' => (string) $incompleteRisks, 'target' => '0'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function goalsByLevel(array $filters): array
    {
        $query = Goal::query()->where('status', Goal::STATUS_ACTIVE)->with('children');
        foreach (['department_id', 'period_id', 'user_id'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key === 'user_id' ? 'owner_user_id' : $key, (int) $filters[$key]);
            }
        }
        $series = [];
        foreach ($query->get()->groupBy('level') as $level => $goals) {
            $total = '0';
            $weights = '0';
            foreach ($goals as $goal) {
                $weight = (string) ($goal->weight ?? 1);
                $total = bcadd($total, bcmul($this->goalProgress->progressFor($goal), $weight, 8), 8);
                $weights = bcadd($weights, $weight, 4);
            }
            $series[] = [
                'label' => $level,
                'value' => bccomp($weights, '0', 4) > 0 ? bcdiv(bcmul($total, '100', 8), $weights, 2) : '0.00',
            ];
        }

        return ['type' => 'series', 'series' => $series];
    }

    private function tasksByStatus(array $filters, Carbon $asOf): array
    {
        $statuses = [
            Task::STATUS_NOT_STARTED,
            Task::STATUS_IN_PROGRESS,
            Task::STATUS_BLOCKED,
            Task::STATUS_DONE,
            Task::STATUS_TO_VERIFY,
            Task::STATUS_N_A,
        ];

        $series = [];
        foreach ($statuses as $status) {
            $count = $this->scopedTasksQuery($filters)
                ->where('status', $status)
                ->count();
            $series[] = [
                'label' => $status,
                'value' => (string) $count,
            ];
        }

        return [
            'type' => 'series',
            'series' => $series,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function tasksOnTimeTrend(array $filters, Carbon $asOf): array
    {
        $weekCount = (int) ($filters['week_count'] ?? 8);
        $series = [];

        for ($i = $weekCount - 1; $i >= 0; $i--) {
            $weekEnding = $asOf->copy()->startOfWeek()->subWeeks($i)->endOfWeek();
            $weekStart = $weekEnding->copy()->startOfWeek();

            $completed = $this->scopedTasksQuery($filters)
                ->where('status', Task::STATUS_DONE)
                ->whereNotNull('completed_at')
                ->whereBetween('completed_at', [$weekStart, $weekEnding])
                ->get();

            $total = $completed->count();
            $onTime = $completed->filter(function (Task $task): bool {
                return $task->completed_at !== null
                    && $task->due_date !== null
                    && $task->completed_at->lte($task->due_date->endOfDay());
            })->count();

            $rate = $total === 0
                ? '0.00'
                : number_format(($onTime / $total) * 100, 2, '.', '');

            $series[] = [
                'label' => $weekEnding->toDateString(),
                'value' => $rate,
                'meta' => ['completed' => (string) $total, 'on_time' => (string) $onTime],
            ];
        }

        return [
            'type' => 'series',
            'series' => $series,
            'meta' => ['week_count' => $weekCount],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function evidenceByStatus(array $filters, Carbon $asOf): array
    {
        $statuses = [
            Evidence::STATUS_PENDING,
            Evidence::STATUS_VERIFIED,
            Evidence::STATUS_RETURNED,
        ];

        $series = [];
        foreach ($statuses as $status) {
            $query = Evidence::query()->where('status', $status);
            if (isset($filters['department_id'])) {
                $departmentId = (int) $filters['department_id'];
                $query->whereHas('uploader', fn ($q) => $q->where('department_id', $departmentId));
            }
            if (isset($filters['user_id'])) {
                $query->where('uploaded_by', (int) $filters['user_id']);
            }

            $series[] = [
                'label' => $status,
                'value' => (string) $query->count(),
            ];
        }

        return [
            'type' => 'series',
            'series' => $series,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function risksByRating(array $filters, Carbon $asOf): array
    {
        $ratings = [Risk::RATING_RED, Risk::RATING_AMBER, Risk::RATING_GREEN];
        $series = [];

        foreach ($ratings as $rating) {
            $count = $this->scopedRisksQuery($filters)->where('rating', $rating)->count();
            $series[] = [
                'label' => $rating,
                'value' => (string) $count,
            ];
        }

        return [
            'type' => 'series',
            'series' => $series,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function routineCompletionRate(array $filters, Carbon $asOf): array
    {
        $period = $this->resolvePeriod($filters);
        $rate = $this->departmentRoutineRate($this->resolveDepartmentId($filters), $period);

        return [
            'type' => 'scalar',
            'value' => $rate,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function scorecardWeeklyTrend(array $filters, Carbon $asOf): array
    {
        $weekCount = (int) ($filters['week_count'] ?? 8);
        $departmentId = $this->resolveDepartmentId($filters);
        $userId = isset($filters['user_id']) ? (int) $filters['user_id'] : null;
        $series = [];

        for ($i = $weekCount - 1; $i >= 0; $i--) {
            $weekEnding = $asOf->copy()->startOfWeek()->subWeeks($i)->endOfWeek();
            $query = ScorecardEntry::query()->whereDate('week_ending', $weekEnding->toDateString());

            if ($userId !== null) {
                $query->where('user_id', $userId);
            } elseif ($departmentId !== null) {
                $query->whereHas('user', fn ($q) => $q->where('department_id', $departmentId));
            }

            $avg = $query->avg('score');
            $value = $avg !== null ? number_format((float) $avg, 2, '.', '') : '0.00';

            $ragQuery = clone $query;
            $ragDominant = $ragQuery->select('rag')->groupBy('rag')->orderByRaw('COUNT(*) DESC')->value('rag');

            $series[] = [
                'label' => $weekEnding->toDateString(),
                'value' => $value,
                'meta' => ['rag' => $ragDominant],
            ];
        }

        return [
            'type' => 'series',
            'series' => $series,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function kpiUser(array $filters, Carbon $asOf): array
    {
        $userId = (int) ($filters['user_id'] ?? 0);
        abort_if($userId === 0, 422, 'user_id filter is required for kpi_user.');

        $period = $this->resolvePeriod($filters);
        $snapshot = KpiSnapshot::query()
            ->where('entity_type', KpiSnapshot::ENTITY_USER)
            ->where('entity_id', $userId)
            ->where('period_id', $period->id)
            ->first();

        if ($snapshot === null) {
            $computed = $this->kpiService->computeUserSnapshot(
                User::query()->findOrFail($userId),
                $period,
            );

            return [
                'type' => 'scalar',
                'value' => $computed['score'],
                'meta' => ['metrics' => $computed['metrics'], 'source' => 'computed'],
            ];
        }

        return [
            'type' => 'scalar',
            'value' => number_format((float) $snapshot->score, 2, '.', ''),
            'meta' => ['metrics' => $snapshot->metrics, 'source' => 'snapshot'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function kpiDepartment(array $filters, Carbon $asOf): array
    {
        $departmentId = $this->resolveDepartmentId($filters);
        abort_if($departmentId === null, 422, 'department_id filter is required for kpi_department.');

        $period = $this->resolvePeriod($filters);
        $snapshot = KpiSnapshot::query()
            ->where('entity_type', KpiSnapshot::ENTITY_DEPARTMENT)
            ->where('entity_id', $departmentId)
            ->where('period_id', $period->id)
            ->first();

        if ($snapshot === null) {
            $computed = $this->kpiService->computeDepartmentSnapshot(
                Department::query()->findOrFail($departmentId),
                $period,
            );

            return [
                'type' => 'scalar',
                'value' => $computed['score'],
                'meta' => ['metrics' => $computed['metrics'], 'source' => 'computed'],
            ];
        }

        return [
            'type' => 'scalar',
            'value' => number_format((float) $snapshot->score, 2, '.', ''),
            'meta' => ['metrics' => $snapshot->metrics, 'source' => 'snapshot'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function kpiOrganization(array $filters, Carbon $asOf): array
    {
        $period = $this->resolvePeriod($filters);
        $snapshot = KpiSnapshot::query()
            ->where('entity_type', KpiSnapshot::ENTITY_ORGANIZATION)
            ->where('entity_id', 0)
            ->where('period_id', $period->id)
            ->first();

        if ($snapshot === null) {
            $computed = $this->kpiService->computeOrganizationSnapshot($period);

            return [
                'type' => 'scalar',
                'value' => $computed['score'],
                'meta' => ['metrics' => $computed['metrics'], 'source' => 'computed'],
            ];
        }

        return [
            'type' => 'scalar',
            'value' => number_format((float) $snapshot->score, 2, '.', ''),
            'meta' => ['metrics' => $snapshot->metrics, 'source' => 'snapshot'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function overdueTasks(array $filters, Carbon $asOf): array
    {
        $tasks = $this->scopedTasksQuery($filters)
            ->whereIn('status', [Task::STATUS_NOT_STARTED, Task::STATUS_IN_PROGRESS, Task::STATUS_BLOCKED, Task::STATUS_TO_VERIFY])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $asOf->toDateString())
            ->orderBy('due_date')
            ->orderBy('id')
            ->get(['id', 'title', 'status', 'due_date', 'assignee_id', 'programme_id']);

        $rows = [];
        foreach ($tasks as $task) {
            if (! $task instanceof Task) {
                continue;
            }

            $rows[] = [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'due_date' => $task->due_date?->toDateString(),
                'assignee_id' => $task->assignee_id,
                'programme_id' => $task->programme_id,
            ];
        }

        return [
            'type' => 'table',
            'columns' => ['id', 'title', 'status', 'due_date', 'assignee_id', 'programme_id'],
            'rows' => $rows,
            'meta' => ['count' => (string) count($rows)],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function sumReadinessField(array $filters, Carbon $asOf, string $field): int
    {
        $total = 0;
        foreach ($this->scopedProgrammes($filters) as $programme) {
            $readiness = $this->readinessService->forProgramme($programme, $asOf);
            $total += (int) $readiness[$field];
        }

        return $total;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Programme>
     */
    private function scopedProgrammes(array $filters)
    {
        $query = Programme::query();

        if (isset($filters['programme_id'])) {
            $query->where('id', (int) $filters['programme_id']);
        }

        if (isset($filters['department_id'])) {
            $query->where('department_id', (int) $filters['department_id']);
        }

        return $query->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scopedTasksQuery(array $filters): Builder
    {
        $query = Task::query();

        if (isset($filters['programme_id'])) {
            $query->where('programme_id', (int) $filters['programme_id']);
        }

        if (isset($filters['user_id'])) {
            $query->where('assignee_id', (int) $filters['user_id']);
        }

        if (isset($filters['department_id'])) {
            $departmentId = (int) $filters['department_id'];
            $query->where(function (Builder $inner) use ($departmentId): void {
                $inner->whereHas('programme', fn ($q) => $q->where('department_id', $departmentId))
                    ->orWhereHas('assignee', fn ($q) => $q->where('department_id', $departmentId));
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scopedRisksQuery(array $filters): Builder
    {
        $query = Risk::query();

        if (isset($filters['programme_id'])) {
            $query->where('programme_id', (int) $filters['programme_id']);
        }

        if (isset($filters['department_id'])) {
            $departmentId = (int) $filters['department_id'];
            $query->whereHas('programme', fn ($q) => $q->where('department_id', $departmentId));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scopedCommitmentsQuery(array $filters): Builder
    {
        $query = Commitment::query();

        if (isset($filters['programme_id'])) {
            $query->where('programme_id', (int) $filters['programme_id']);
        }

        if (isset($filters['department_id'])) {
            $departmentId = (int) $filters['department_id'];
            $query->whereHas('programme', fn ($q) => $q->where('department_id', $departmentId));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scopedReviewsQuery(array $filters): Builder
    {
        $query = Review::query();

        if (isset($filters['programme_id'])) {
            $query->where('programme_id', (int) $filters['programme_id']);
        }

        if (isset($filters['department_id'])) {
            $departmentId = (int) $filters['department_id'];
            $query->whereHas('programme', fn ($q) => $q->where('department_id', $departmentId));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolveDepartmentId(array $filters): ?int
    {
        return isset($filters['department_id']) ? (int) $filters['department_id'] : null;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolvePeriod(array $filters): Period
    {
        if (isset($filters['period_id'])) {
            return Period::query()->findOrFail((int) $filters['period_id']);
        }

        $period = Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->orderByDesc('starts_on')
            ->first();

        if ($period !== null) {
            return $period;
        }

        return Period::query()->orderByDesc('starts_on')->firstOrFail();
    }

    private function departmentRoutineRate(?int $departmentId, Period $period): string
    {
        $query = RoutineCheck::query()
            ->whereBetween('occurrence_on', [
                $period->starts_on?->toDateString(),
                $period->ends_on?->toDateString(),
            ]);

        if ($departmentId !== null) {
            $query->whereHas('user', fn ($q) => $q->where('department_id', $departmentId));
        }

        $total = (clone $query)->whereIn('status', [
            RoutineCheck::STATUS_DONE,
            RoutineCheck::STATUS_MISSED,
            RoutineCheck::STATUS_PENDING,
        ])->count();

        if ($total === 0) {
            return '0.00';
        }

        $done = (clone $query)->where('status', RoutineCheck::STATUS_DONE)->count();

        return number_format(($done / $total) * 100, 2, '.', '');
    }
}
