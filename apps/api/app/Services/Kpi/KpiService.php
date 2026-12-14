<?php

namespace App\Services\Kpi;

use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use App\Models\Department;
use App\Models\KpiConfig;
use App\Models\KpiSnapshot;
use App\Models\Period;
use App\Models\ScorecardEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class KpiService
{
    /** @var array<string, int> */
    public const DEFAULT_WEIGHTS = [
        'scorecard' => 60,
        'appraisal' => 40,
    ];

    public function resolveWeights(Period $period, ?int $departmentId = null): array
    {
        if ($departmentId !== null) {
            $departmentConfig = KpiConfig::query()
                ->where('period_id', $period->id)
                ->where('scope', KpiConfig::SCOPE_DEPARTMENT)
                ->where('scope_id', $departmentId)
                ->first();

            if ($departmentConfig !== null) {
                return array_merge(self::DEFAULT_WEIGHTS, $departmentConfig->weights);
            }
        }

        $organizationConfig = KpiConfig::query()
            ->where('period_id', $period->id)
            ->where('scope', KpiConfig::SCOPE_ORGANIZATION)
            ->whereNull('scope_id')
            ->first();

        if ($organizationConfig !== null) {
            return array_merge(self::DEFAULT_WEIGHTS, $organizationConfig->weights);
        }

        return self::DEFAULT_WEIGHTS;
    }

    public function computeUserSnapshot(User $user, Period $period): array
    {
        $weights = $this->resolveWeights($period, $user->department_id);
        $scorecardAvg = $this->averageScorecardScore($user, $period);
        $appraisalScore = $this->finalizedAppraisalScore($user, $period);

        $scorecardWeight = (float) ($weights['scorecard'] ?? self::DEFAULT_WEIGHTS['scorecard']);
        $appraisalWeight = (float) ($weights['appraisal'] ?? self::DEFAULT_WEIGHTS['appraisal']);
        $totalWeight = $scorecardWeight + $appraisalWeight;

        $blended = $totalWeight > 0
            ? (($scorecardAvg * $scorecardWeight) + ($appraisalScore * $appraisalWeight)) / $totalWeight
            : 0.0;

        return [
            'metrics' => [
                'scorecard_avg' => number_format($scorecardAvg, 2, '.', ''),
                'appraisal_score' => number_format($appraisalScore, 2, '.', ''),
                'weights' => [
                    'scorecard' => (string) (int) $scorecardWeight,
                    'appraisal' => (string) (int) $appraisalWeight,
                ],
            ],
            'score' => number_format($blended, 2, '.', ''),
        ];
    }

    public function computeDepartmentSnapshot(Department $department, Period $period): array
    {
        $users = User::query()
            ->where('department_id', $department->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'staff'))
            ->get();

        if ($users->isEmpty()) {
            return [
                'metrics' => ['staff_count' => '0', 'user_snapshots' => []],
                'score' => '0.00',
            ];
        }

        $sum = 0.0;
        $details = [];
        foreach ($users as $user) {
            $snapshot = $this->computeUserSnapshot($user, $period);
            $sum += (float) $snapshot['score'];
            $details[] = [
                'user_id' => $user->id,
                'score' => $snapshot['score'],
            ];
        }

        return [
            'metrics' => [
                'staff_count' => (string) $users->count(),
                'user_snapshots' => $details,
            ],
            'score' => number_format($sum / $users->count(), 2, '.', ''),
        ];
    }

    public function computeOrganizationSnapshot(Period $period): array
    {
        $departments = Department::query()->get();
        if ($departments->isEmpty()) {
            return [
                'metrics' => ['department_snapshots' => []],
                'score' => '0.00',
            ];
        }

        $sum = 0.0;
        $details = [];
        foreach ($departments as $department) {
            $snapshot = $this->computeDepartmentSnapshot($department, $period);
            $headcount = (int) ($snapshot['metrics']['staff_count'] ?? 0);
            $sum += (float) $snapshot['score'];
            $details[] = [
                'department_id' => $department->id,
                'score' => $snapshot['score'],
                'staff_count' => (string) $headcount,
            ];
        }

        return [
            'metrics' => [
                'department_snapshots' => $details,
            ],
            'score' => number_format($sum / $departments->count(), 2, '.', ''),
        ];
    }

    public function storeSnapshot(
        string $entityType,
        int $entityId,
        Period $period,
        bool $force = false,
    ): KpiSnapshot {
        $snapshot = $this->readSnapshot($entityType, $entityId, $period, $force);
        if (! $snapshot->exists || $snapshot->isDirty()) {
            $snapshot->save();
        }

        return $snapshot;
    }

    public function readSnapshot(
        string $entityType,
        int $entityId,
        Period $period,
        bool $force = false,
    ): KpiSnapshot {
        $existing = KpiSnapshot::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('period_id', $period->id)
            ->first();

        if ($existing !== null && ! $force) {
            return $existing;
        }

        $computed = match ($entityType) {
            KpiSnapshot::ENTITY_USER => $this->computeUserSnapshot(
                User::query()->findOrFail($entityId),
                $period,
            ),
            KpiSnapshot::ENTITY_DEPARTMENT => $this->computeDepartmentSnapshot(
                Department::query()->findOrFail($entityId),
                $period,
            ),
            KpiSnapshot::ENTITY_ORGANIZATION => $this->computeOrganizationSnapshot($period),
            default => ['metrics' => [], 'score' => '0.00'],
        };

        $payload = [
            'metrics' => $computed['metrics'],
            'score' => $computed['score'],
            'computed_at' => Carbon::now(),
        ];

        $snapshot = $existing ?? new KpiSnapshot([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'period_id' => $period->id,
        ]);

        return $snapshot->fill($payload);
    }

    /**
     * @return Collection<int, KpiSnapshot>
     */
    public function runPeriodSnapshots(Period $period, bool $force = false): Collection
    {
        $snapshots = collect();

        User::query()
            ->whereHas('roles')
            ->chunkById(100, function ($users) use ($period, $force, $snapshots): void {
                foreach ($users as $user) {
                    $snapshots->push($this->storeSnapshot(
                        KpiSnapshot::ENTITY_USER,
                        $user->id,
                        $period,
                        $force,
                    ));
                }
            });

        Department::query()->chunkById(50, function ($departments) use ($period, $force, $snapshots): void {
            foreach ($departments as $department) {
                $snapshots->push($this->storeSnapshot(
                    KpiSnapshot::ENTITY_DEPARTMENT,
                    $department->id,
                    $period,
                    $force,
                ));
            }
        });

        $snapshots->push($this->storeSnapshot(
            KpiSnapshot::ENTITY_ORGANIZATION,
            0,
            $period,
            $force,
        ));

        return $snapshots;
    }

    private function averageScorecardScore(User $user, Period $period): float
    {
        $avg = ScorecardEntry::query()
            ->where('user_id', $user->id)
            ->whereBetween('week_ending', [
                $period->starts_on?->toDateString(),
                $period->ends_on?->toDateString(),
            ])
            ->avg('score');

        return $avg !== null ? (float) $avg : 0.0;
    }

    private function finalizedAppraisalScore(User $user, Period $period): float
    {
        $cycleIds = AppraisalCycle::query()
            ->where('period_id', $period->id)
            ->pluck('id');

        $appraisal = Appraisal::query()
            ->where('user_id', $user->id)
            ->whereIn('cycle_id', $cycleIds)
            ->where('status', Appraisal::STATUS_FINALIZED)
            ->whereNotNull('total_score')
            ->orderByDesc('finalized_at')
            ->first();

        if ($appraisal === null) {
            return 0.0;
        }

        return ((float) $appraisal->total_score / 5) * 100;
    }
}
