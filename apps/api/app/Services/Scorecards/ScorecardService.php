<?php

namespace App\Services\Scorecards;

use App\Models\Evidence;
use App\Models\Period;
use App\Models\Programme;
use App\Models\RoutineCheck;
use App\Models\ScorecardDefinition;
use App\Models\ScorecardEntry;
use App\Models\ScorecardMeasure;
use App\Models\Task;
use App\Models\User;
use App\Services\Programmes\ReadinessService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ScorecardService
{
    public function __construct(
        private readonly ReadinessService $readinessService,
    ) {}

    public function resolveDefinitionForUser(User $user): ?ScorecardDefinition
    {
        $role = $user->getRoleNames()->first();
        if ($role === null) {
            return null;
        }

        return ScorecardDefinition::query()
            ->where('role', (string) $role)
            ->where('active', true)
            ->orderByDesc('version')
            ->with('measures')
            ->first();
    }

    public function computeAutoValue(string $metricKey, User $user, Carbon $weekEnding): string
    {
        return match ($metricKey) {
            'tasks_on_time_rate' => $this->tasksOnTimeRate($user, $weekEnding),
            'tasks_completed_count' => $this->tasksCompletedCount($user, $weekEnding),
            'routine_checks_ticked_rate' => $this->routineChecksTickedRate($user, $weekEnding),
            'evidence_compliance_rate' => $this->evidenceComplianceRate($user, $weekEnding),
            'programme_readiness' => $this->programmeReadiness($user, $weekEnding),
            default => '0.00',
        };
    }

    /**
     * @param  array<string, mixed>  $requestValues  measure_id => value (string|number)
     * @return array<string, mixed>
     */
    public function buildEntryPayload(
        ScorecardDefinition $definition,
        User $subject,
        Carbon $weekEnding,
        array $requestValues,
        bool $seriousFailure,
    ): array {
        $definition->loadMissing('measures');
        $values = [];

        foreach ($definition->measures->sortBy('sort_order') as $measure) {
            $key = (string) $measure->id;
            $value = match ($measure->source_type) {
                ScorecardMeasure::SOURCE_AUTO => $this->computeAutoValue(
                    (string) $measure->metric_key,
                    $subject,
                    $weekEnding,
                ),
                ScorecardMeasure::SOURCE_ENTERED, ScorecardMeasure::SOURCE_ASSESSED => $this->normalizeMeasureValue(
                    $requestValues[$key] ?? $requestValues[$measure->metric_key ?? ''] ?? '0',
                ),
                default => '0.00',
            };

            $values[$key] = [
                'measure_id' => $measure->id,
                'name' => $measure->name,
                'source_type' => $measure->source_type,
                'metric_key' => $measure->metric_key,
                'value' => $value,
            ];
        }

        [$score, $rag] = $this->computeScoreAndRag($definition, $values, $seriousFailure);

        return [
            'values' => $values,
            'score' => $score,
            'rag' => $rag,
            'serious_failure' => $seriousFailure,
        ];
    }

    /**
     * @param  array<string, mixed>  $requestValues
     */
    public function saveEntry(
        User $actor,
        User $subject,
        Carbon $weekEnding,
        array $requestValues,
        bool $seriousFailure = false,
        ?ScorecardDefinition $definition = null,
    ): ScorecardEntry {
        $definition ??= $this->resolveDefinitionForUser($subject);
        if ($definition === null) {
            throw new InvalidArgumentException('No active scorecard definition for this user.');
        }

        $this->assertPeriodOpenForWeek($weekEnding);

        $payload = $this->buildEntryPayload($definition, $subject, $weekEnding, $requestValues, $seriousFailure);

        return DB::transaction(function () use ($actor, $subject, $definition, $weekEnding, $payload): ScorecardEntry {
            return ScorecardEntry::query()->updateOrCreate(
                [
                    'user_id' => $subject->id,
                    'definition_id' => $definition->id,
                    'week_ending' => $weekEnding->toDateString(),
                ],
                [
                    'values' => $payload['values'],
                    'score' => $payload['score'],
                    'rag' => $payload['rag'],
                    'serious_failure' => $payload['serious_failure'],
                    'entered_by' => $actor->id,
                ],
            );
        });
    }

    /**
     * @param  array<string, array<string, mixed>>  $values
     * @return array{0: string, 1: string|null}
     */
    private function computeScoreAndRag(ScorecardDefinition $definition, array $values, bool $seriousFailure): array
    {
        $definition->loadMissing('measures');
        $measures = $definition->measures;

        if ($definition->scoring_style === ScorecardDefinition::SCORING_TARGET) {
            $total = $measures->count();
            if ($total === 0) {
                return ['0.00', ScorecardEntry::RAG_RED];
            }

            $met = 0;
            foreach ($measures as $measure) {
                $raw = (float) ($values[(string) $measure->id]['value'] ?? 0);
                $target = (float) ($measure->target ?? 100);
                if ($raw >= $target) {
                    $met++;
                }
            }

            $score = number_format(($met / $total) * 100, 2, '.', '');
            $rag = $this->ragForTargetScore($score, $seriousFailure);

            return [$score, $rag];
        }

        $weightSum = 0.0;
        $attainedSum = 0.0;

        foreach ($measures as $measure) {
            $weight = (float) ($measure->weight ?? 0);
            if ($weight <= 0) {
                continue;
            }

            $raw = (float) ($values[(string) $measure->id]['value'] ?? 0);
            $attainedPct = min(100.0, $raw);
            $attainedSum += ($attainedPct / 100) * $weight;
            $weightSum += $weight;
        }

        $score = $weightSum > 0
            ? number_format(($attainedSum / $weightSum) * 100, 2, '.', '')
            : '0.00';

        return [$score, null];
    }

    private function ragForTargetScore(string $scorePct, bool $seriousFailure): string
    {
        if ($seriousFailure) {
            return ScorecardEntry::RAG_RED;
        }

        $score = (float) $scorePct;
        if ($score >= 90) {
            return ScorecardEntry::RAG_GREEN;
        }
        if ($score >= 75) {
            return ScorecardEntry::RAG_AMBER;
        }

        return ScorecardEntry::RAG_RED;
    }

    private function normalizeMeasureValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function weekBounds(Carbon $weekEnding): array
    {
        $end = $weekEnding->copy()->endOfDay();
        // Carbon week day: Monday = 1 (avoid referencing UnitValue through Carbon child).
        $start = $weekEnding->copy()->startOfWeek(1)->startOfDay();

        return [$start, $end];
    }

    private function tasksOnTimeRate(User $user, Carbon $weekEnding): string
    {
        [$start, $end] = $this->weekBounds($weekEnding);

        $completed = Task::query()
            ->where('assignee_id', $user->id)
            ->where('status', Task::STATUS_DONE)
            ->whereBetween('completed_at', [$start, $end])
            ->get();

        $total = $completed->count();
        if ($total === 0) {
            return '0.00';
        }

        $onTime = $completed->filter(function (Task $task): bool {
            if ($task->completed_at === null) {
                return false;
            }

            return $task->completed_at->toDateString() <= $task->baseline_due_date->toDateString();
        })->count();

        return number_format(($onTime / $total) * 100, 2, '.', '');
    }

    private function tasksCompletedCount(User $user, Carbon $weekEnding): string
    {
        [$start, $end] = $this->weekBounds($weekEnding);

        $count = Task::query()
            ->where('assignee_id', $user->id)
            ->where('status', Task::STATUS_DONE)
            ->whereBetween('completed_at', [$start, $end])
            ->count();

        return number_format($count, 2, '.', '');
    }

    private function routineChecksTickedRate(User $user, Carbon $weekEnding): string
    {
        [$start, $end] = $this->weekBounds($weekEnding);

        $checks = RoutineCheck::query()
            ->where('user_id', $user->id)
            ->whereBetween('occurrence_on', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status', [RoutineCheck::STATUS_DONE, RoutineCheck::STATUS_MISSED])
            ->get();

        $done = $checks->where('status', RoutineCheck::STATUS_DONE)->count();
        $missed = $checks->where('status', RoutineCheck::STATUS_MISSED)->count();
        $denom = $done + $missed;

        if ($denom === 0) {
            return '0.00';
        }

        return number_format(($done / $denom) * 100, 2, '.', '');
    }

    private function evidenceComplianceRate(User $user, Carbon $weekEnding): string
    {
        [$start, $end] = $this->weekBounds($weekEnding);

        $doneTasks = Task::query()
            ->where('assignee_id', $user->id)
            ->where('status', Task::STATUS_DONE)
            ->whereBetween('completed_at', [$start, $end])
            ->with(['evidence' => fn ($q) => $q->where('status', Evidence::STATUS_VERIFIED)])
            ->get();

        $total = $doneTasks->count();
        if ($total === 0) {
            return '0.00';
        }

        $withEvidence = $doneTasks->filter(fn (Task $task): bool => $task->evidence->isNotEmpty())->count();

        return number_format(($withEvidence / $total) * 100, 2, '.', '');
    }

    private function programmeReadiness(User $user, Carbon $weekEnding): string
    {
        if ($user->department_id === null) {
            return '0.00';
        }

        $programmes = Programme::query()
            ->where('department_id', $user->department_id)
            ->where('status', Programme::STATUS_ACTIVE)
            ->get();

        if ($programmes->isEmpty()) {
            return '0.00';
        }

        $asOf = $weekEnding->copy()->startOfDay();
        $sum = 0.0;
        foreach ($programmes as $programme) {
            $sum += (float) $this->readinessService->forProgramme($programme, $asOf)['readiness_pct'];
        }

        return number_format($sum / $programmes->count(), 2, '.', '');
    }

    private function assertPeriodOpenForWeek(Carbon $weekEnding): void
    {
        $period = Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->whereDate('starts_on', '<=', $weekEnding)
            ->whereDate('ends_on', '>=', $weekEnding)
            ->first();

        if ($period === null) {
            throw new InvalidArgumentException('No open period covers this scorecard week.');
        }
    }
}