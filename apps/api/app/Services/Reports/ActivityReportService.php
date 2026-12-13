<?php

namespace App\Services\Reports;

use App\Models\ActivityReport;
use App\Models\RoutineCheck;
use App\Models\ScheduleItem;
use App\Models\Task;
use App\Models\User;
use App\Services\Routines\WorkingDays;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ActivityReportService
{
    private const WEEK_STARTS_ON_MONDAY = 1;

    public function __construct(
        private readonly WorkingDays $workingDays,
    ) {}

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    public function resolvePeriod(string $rangeType, ?CarbonInterface $anchor = null): array
    {
        $day = Carbon::parse($anchor ?? now())->startOfDay();

        return match ($rangeType) {
            ActivityReport::RANGE_DAILY => [
                'start' => $day->copy(),
                'end' => $day->copy(),
            ],
            ActivityReport::RANGE_WEEKLY => [
                'start' => $day->copy()->startOfWeek(self::WEEK_STARTS_ON_MONDAY),
                'end' => $day->copy()->startOfWeek(self::WEEK_STARTS_ON_MONDAY)->addDays(6),
            ],
            ActivityReport::RANGE_MONTHLY => [
                'start' => $day->copy()->startOfMonth(),
                'end' => $day->copy()->endOfMonth()->startOfDay(),
            ],
            default => throw new InvalidArgumentException('Invalid report range type.'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function build(User $subject, string $rangeType, ?CarbonInterface $anchor = null): array
    {
        $period = $this->resolvePeriod($rangeType, $anchor);
        $start = $period['start'];
        $end = $period['end'];

        $tasks = $this->completedTasks($subject, $start, $end);
        $scheduleItems = $this->completedScheduleItems($subject, $start, $end);
        $routines = $this->completedRoutines($subject, $start, $end);

        $lateTasks = 0;
        $estimatedHours = 0.0;
        foreach ($tasks as $task) {
            /** @var Task $task */
            if ($this->isLate($task)) {
                $lateTasks++;
            }
            $estimatedHours += (float) ($task->estimated_hours ?? 0);
        }

        return [
            'user' => [
                'id' => $subject->id,
                'name' => $subject->name,
                'email' => $subject->email,
                'department_id' => $subject->department_id,
            ],
            'range_type' => $rangeType,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'generated_at' => Carbon::now()->toIso8601String(),
            'totals' => [
                'tasks_completed' => $tasks->count(),
                'tasks_late' => $lateTasks,
                'schedule_items_done' => $scheduleItems->count(),
                'routines_done' => $routines->count(),
                'working_days' => $this->countWorkingDays($start, $end),
                'estimated_hours' => $estimatedHours,
            ],
            'tasks' => $this->serializeTasks($tasks),
            'schedule_items' => $this->serializeScheduleItems($scheduleItems),
            'routines' => $this->serializeRoutines($routines),
            'narrative' => $this->narrative(
                $rangeType,
                $start,
                $end,
                $tasks->count(),
                $scheduleItems->count(),
                $routines->count(),
                $lateTasks,
            ),
        ];
    }

    public function save(User $subject, User $actor, string $rangeType, ?CarbonInterface $anchor = null): ActivityReport
    {
        $report = $this->build($subject, $rangeType, $anchor);

        return ActivityReport::query()->updateOrCreate(
            [
                'user_id' => $subject->id,
                'range_type' => $rangeType,
                'period_start' => $report['period_start'],
                'period_end' => $report['period_end'],
            ],
            [
                'generated_by' => $actor->id,
                'summary' => $report,
                'generated_at' => Carbon::now(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function toCsv(array $report): string
    {
        $lines = [];
        $lines[] = $this->csvRow(['Section', 'Field', 'Value']);
        $lines[] = $this->csvRow(['meta', 'user', (string) data_get($report, 'user.name', '')]);
        $lines[] = $this->csvRow(['meta', 'range', (string) data_get($report, 'range_type', '')]);
        $lines[] = $this->csvRow(['meta', 'period_start', (string) data_get($report, 'period_start', '')]);
        $lines[] = $this->csvRow(['meta', 'period_end', (string) data_get($report, 'period_end', '')]);
        $lines[] = $this->csvRow(['meta', 'narrative', (string) data_get($report, 'narrative', '')]);

        foreach ((array) data_get($report, 'totals', []) as $key => $value) {
            $lines[] = $this->csvRow(['totals', (string) $key, (string) $value]);
        }

        foreach ((array) data_get($report, 'tasks', []) as $task) {
            $task = (array) $task;
            $lines[] = $this->csvRow([
                'task',
                (string) ($task['title'] ?? ''),
                sprintf(
                    'completed=%s; due=%s; late=%s',
                    $task['completed_at'] ?? '',
                    $task['due_date'] ?? '',
                    ! empty($task['late']) ? 'yes' : 'no',
                ),
            ]);
        }

        foreach ((array) data_get($report, 'schedule_items', []) as $item) {
            $item = (array) $item;
            $lines[] = $this->csvRow([
                'schedule',
                (string) ($item['description'] ?? 'block'),
                sprintf(
                    '%s %s-%s',
                    $item['date'] ?? '',
                    substr((string) ($item['start_time'] ?? ''), 0, 5),
                    substr((string) ($item['end_time'] ?? ''), 0, 5),
                ),
            ]);
        }

        foreach ((array) data_get($report, 'routines', []) as $routine) {
            $routine = (array) $routine;
            $lines[] = $this->csvRow([
                'routine',
                (string) ($routine['check_text'] ?? ''),
                (string) ($routine['occurrence_on'] ?? ''),
            ]);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return Collection<int, Task>
     */
    private function completedTasks(User $subject, Carbon $start, Carbon $end): Collection
    {
        return Task::query()
            ->where('assignee_id', $subject->id)
            ->where('status', Task::STATUS_DONE)
            ->whereNotNull('completed_at')
            ->whereDate('completed_at', '>=', $start->toDateString())
            ->whereDate('completed_at', '<=', $end->toDateString())
            ->orderBy('completed_at')
            ->get();
    }

    /**
     * @return Collection<int, ScheduleItem>
     */
    private function completedScheduleItems(User $subject, Carbon $start, Carbon $end): Collection
    {
        return ScheduleItem::query()
            ->where('user_id', $subject->id)
            ->where('status', ScheduleItem::STATUS_DONE)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @return Collection<int, RoutineCheck>
     */
    private function completedRoutines(User $subject, Carbon $start, Carbon $end): Collection
    {
        return RoutineCheck::query()
            ->with('template')
            ->where('user_id', $subject->id)
            ->where('status', RoutineCheck::STATUS_DONE)
            ->whereDate('occurrence_on', '>=', $start->toDateString())
            ->whereDate('occurrence_on', '<=', $end->toDateString())
            ->orderBy('occurrence_on')
            ->get();
    }

    private function isLate(Task $task): bool
    {
        return $task->completed_at !== null
            && $task->completed_at->greaterThan($task->baseline_due_date->endOfDay());
    }

    private function countWorkingDays(Carbon $start, Carbon $end): int
    {
        $workingDaysInPeriod = 0;

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            if ($this->workingDays->isWorkingDay($cursor)) {
                $workingDaysInPeriod++;
            }
        }

        return $workingDaysInPeriod;
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return list<array<string, mixed>>
     */
    private function serializeTasks(Collection $tasks): array
    {
        $rows = [];

        foreach ($tasks as $task) {
            /** @var Task $task */
            $rows[] = [
                'id' => $task->id,
                'title' => $task->title,
                'priority' => $task->priority,
                'completed_at' => $task->completed_at?->toIso8601String(),
                'baseline_due_date' => $task->baseline_due_date->toDateString(),
                'due_date' => $task->due_date->toDateString(),
                'estimated_hours' => $task->estimated_hours,
                'late' => $this->isLate($task),
            ];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, ScheduleItem>  $scheduleItems
     * @return list<array<string, mixed>>
     */
    private function serializeScheduleItems(Collection $scheduleItems): array
    {
        $rows = [];

        foreach ($scheduleItems as $item) {
            /** @var ScheduleItem $item */
            $rows[] = [
                'id' => $item->id,
                'date' => $item->date?->toDateString(),
                'start_time' => $item->start_time,
                'end_time' => $item->end_time,
                'description' => $item->description,
                'task_id' => $item->task_id,
            ];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, RoutineCheck>  $routines
     * @return list<array<string, mixed>>
     */
    private function serializeRoutines(Collection $routines): array
    {
        $rows = [];

        foreach ($routines as $check) {
            /** @var RoutineCheck $check */
            $rows[] = [
                'id' => $check->id,
                'occurrence_on' => $check->occurrence_on?->toDateString(),
                'check_text' => $check->template?->check_text,
                'done_at' => $check->done_at?->toIso8601String(),
                'note' => $check->note,
            ];
        }

        return $rows;
    }

    private function narrative(
        string $rangeType,
        Carbon $start,
        Carbon $end,
        int $tasks,
        int $schedule,
        int $routines,
        int $late,
    ): string {
        $periodLabel = match ($rangeType) {
            ActivityReport::RANGE_DAILY => $start->toFormattedDateString(),
            ActivityReport::RANGE_WEEKLY => sprintf(
                'week of %s to %s',
                $start->toFormattedDateString(),
                $end->toFormattedDateString(),
            ),
            default => $start->format('F Y'),
        };

        $lateClause = $late > 0
            ? sprintf(' %d task(s) were completed after the baseline due date.', $late)
            : ' All completed tasks met the baseline due date.';

        return sprintf(
            '%s activity report for %s: completed %d task(s), %d schedule block(s), and %d routine check(s).%s',
            ucfirst($rangeType),
            $periodLabel,
            $tasks,
            $schedule,
            $routines,
            $lateClause,
        );
    }

    /**
     * @param  list<string>  $columns
     */
    private function csvRow(array $columns): string
    {
        $cells = [];

        foreach ($columns as $value) {
            $cells[] = '"'.str_replace('"', '""', $value).'"';
        }

        return implode(',', $cells);
    }
}
