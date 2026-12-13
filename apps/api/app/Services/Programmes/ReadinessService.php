<?php

namespace App\Services\Programmes;

use App\Models\Programme;
use App\Models\ReadinessTarget;
use App\Models\Task;
use App\Models\TemplatePhase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReadinessService
{
    public const RAG_GREEN = 'green';

    public const RAG_AMBER = 'amber';

    public const RAG_RED = 'red';

    public const RAG_TO_VERIFY = 'to_verify';

    /**
     * Default targets when department has none configured (PRD 4.13).
     *
     * @return list<array{days_to_go_max: int, target: string}>
     */
    public function defaultTargets(): array
    {
        return [
            ['days_to_go_max' => 7, 'target' => '98.00'],
            ['days_to_go_max' => 14, 'target' => '95.00'],
            ['days_to_go_max' => 30, 'target' => '90.00'],
            ['days_to_go_max' => 60, 'target' => '85.00'],
            ['days_to_go_max' => 99999, 'target' => '80.00'],
        ];
    }

    /**
     * @return array{
     *     programme_id: int,
     *     days_to_go: int|null,
     *     due_to_date: int,
     *     done: int,
     *     readiness_pct: string,
     *     target_pct: string,
     *     rag: string,
     *     overdue: int,
     *     to_verify: int,
     *     phase_today: array{id: int, name: string, phase_no: int}|null
     * }
     */
    public function forProgramme(Programme $programme, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? Carbon::now())->startOfDay();

        $tasks = Task::query()
            ->where('programme_id', $programme->id)
            ->get();

        $eligible = $tasks->filter(fn (Task $task): bool => $task->countsTowardReadiness());

        $dueToDate = $eligible->filter(function (Task $task) use ($asOf): bool {
            return $task->due_date !== null && $task->due_date->lte($asOf);
        });

        $done = $dueToDate->filter(fn (Task $task): bool => $task->status === Task::STATUS_DONE);

        $dueCount = $dueToDate->count();
        $doneCount = $done->count();
        $pct = $dueCount === 0
            ? '100.00'
            : number_format(($doneCount / $dueCount) * 100, 2, '.', '');

        $toVerify = $tasks->where('status', Task::STATUS_TO_VERIFY)->count();

        $overdue = $eligible->filter(function (Task $task) use ($asOf): bool {
            return in_array($task->status, [Task::STATUS_NOT_STARTED, Task::STATUS_IN_PROGRESS], true)
                && $task->due_date !== null
                && $task->due_date->lt($asOf);
        })->count();

        $daysToGo = null;
        if ($programme->start_date !== null) {
            $daysToGo = (int) $asOf->diffInDays($programme->start_date, false);
        }

        $target = $this->targetFor($programme->department_id, $daysToGo);
        $rag = $toVerify > 0
            ? self::RAG_TO_VERIFY
            : $this->ragFor($pct, $target);

        return [
            'programme_id' => $programme->id,
            'days_to_go' => $daysToGo,
            'due_to_date' => $dueCount,
            'done' => $doneCount,
            'readiness_pct' => $pct,
            'target_pct' => $target,
            'rag' => $rag,
            'overdue' => $overdue,
            'to_verify' => $toVerify,
            'phase_today' => $this->phaseToday($programme, $daysToGo),
        ];
    }

    public function targetFor(int $departmentId, ?int $daysToGo): string
    {
        /** @var Collection<int, ReadinessTarget> $configured */
        $configured = ReadinessTarget::query()
            ->where('department_id', $departmentId)
            ->orderBy('days_to_go_max')
            ->get();

        $bands = $configured->isEmpty()
            ? collect($this->defaultTargets())
            : $configured->map(fn (ReadinessTarget $t): array => [
                'days_to_go_max' => $t->days_to_go_max,
                'target' => (string) $t->target,
            ]);

        $days = $daysToGo ?? 99999;
        // Use absolute distance for post-event days as well.
        $distance = abs($days);

        foreach ($bands as $band) {
            if ($distance <= (int) $band['days_to_go_max']) {
                return number_format((float) $band['target'], 2, '.', '');
            }
        }

        return '80.00';
    }

    public function ragFor(string $readinessPct, string $targetPct): string
    {
        $readiness = (float) $readinessPct;
        $target = (float) $targetPct;

        if ($readiness >= $target) {
            return self::RAG_GREEN;
        }

        if ($readiness >= ($target - 10)) {
            return self::RAG_AMBER;
        }

        return self::RAG_RED;
    }

    /**
     * @return array{id: int, name: string, phase_no: int}|null
     */
    private function phaseToday(Programme $programme, ?int $daysToGo): ?array
    {
        if ($programme->template_id === null || $daysToGo === null) {
            return null;
        }

        // Windows are relative days-to-go bands (e.g. 365..300 before the programme date).
        $phase = TemplatePhase::query()
            ->where('template_id', $programme->template_id)
            ->orderBy('phase_no')
            ->get()
            ->first(function (TemplatePhase $candidate) use ($daysToGo): bool {
                $hi = max($candidate->window_start_days, $candidate->window_end_days);
                $lo = min($candidate->window_start_days, $candidate->window_end_days);

                return $daysToGo <= $hi && $daysToGo >= $lo;
            });

        if ($phase === null) {
            return null;
        }

        return [
            'id' => $phase->id,
            'name' => $phase->name,
            'phase_no' => $phase->phase_no,
        ];
    }
}
