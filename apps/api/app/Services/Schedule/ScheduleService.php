<?php

namespace App\Services\Schedule;

use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    public const ASSIGNMENT_NOTE = 'Auto-added from assigned task';

    /**
     * @return Collection<int, ScheduleItem>
     */
    public function generateWeekFromTemplate(User $user, Carbon $weekStart): Collection
    {
        $weekStart = $weekStart->copy()->startOfDay();
        if (! $weekStart->isMonday()) {
            $weekStart->startOfWeek(1); // Monday (ISO)
        }

        $roles = $user->getRoleNames()->all();

        if ($roles === []) {
            return collect();
        }

        $templates = ScheduleTemplate::query()
            ->whereIn('role', $roles)
            ->get();

        $created = collect();

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $weekStart->copy()->addDays($offset);
            $isoDay = $date->dayOfWeekIso;

            foreach ($templates->where('day_of_week', $isoDay) as $template) {
                $startTime = $this->normalizeTime($template->start_time);

                $item = ScheduleItem::query()
                    ->where('user_id', $user->id)
                    ->whereNull('task_id')
                    ->whereDate('date', $date->toDateString())
                    ->where('start_time', $startTime)
                    ->first();

                if ($item === null) {
                    $item = ScheduleItem::query()->create([
                        'user_id' => $user->id,
                        'date' => $date->toDateString(),
                        'start_time' => $startTime,
                        'end_time' => $this->normalizeTime($template->end_time),
                        'description' => $template->activity,
                        'status' => ScheduleItem::STATUS_PLANNED,
                    ]);
                }

                $created->push($item);
            }
        }

        return $created->unique('id')->values();
    }

    /**
     * Ensure an assigned task appears on the assignee's day plan (alongside template blocks).
     */
    public function syncTaskAssignment(Task $task, ?int $previousAssigneeId = null): ?ScheduleItem
    {
        if ($previousAssigneeId !== null && (int) $previousAssigneeId !== (int) $task->assignee_id) {
            ScheduleItem::query()
                ->where('task_id', $task->id)
                ->where('user_id', $previousAssigneeId)
                ->where('notes', self::ASSIGNMENT_NOTE)
                ->where('status', ScheduleItem::STATUS_PLANNED)
                ->delete();
        }

        if ($task->assignee_id === null || ! $task->countsTowardReadiness()) {
            ScheduleItem::query()
                ->where('task_id', $task->id)
                ->where('notes', self::ASSIGNMENT_NOTE)
                ->delete();

            return null;
        }

        $date = $this->scheduleDateForTask($task);
        $existing = ScheduleItem::query()
            ->where('task_id', $task->id)
            ->where('user_id', $task->assignee_id)
            ->where('notes', self::ASSIGNMENT_NOTE)
            ->orderByDesc('id')
            ->first();

        if ($existing !== null) {
            if ($existing->date->toDateString() !== $date) {
                [$existing->start_time, $existing->end_time] = $this->nextFreeSlot((int) $task->assignee_id, $date);
                $existing->date = $date;
            }
            $existing->description = $this->taskScheduleDescription($task);
            $existing->status = $task->isComplete() ? ScheduleItem::STATUS_DONE : ScheduleItem::STATUS_PLANNED;
            $existing->save();

            return $existing;
        }

        [$start, $end] = $this->nextFreeSlot((int) $task->assignee_id, $date);

        return ScheduleItem::query()->create([
            'user_id' => $task->assignee_id,
            'date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'task_id' => $task->id,
            'description' => $this->taskScheduleDescription($task),
            'status' => $task->isComplete()
                ? ScheduleItem::STATUS_DONE
                : ScheduleItem::STATUS_PLANNED,
            'notes' => self::ASSIGNMENT_NOTE,
        ]);
    }

    public function markTaskScheduleDone(Task $task): void
    {
        ScheduleItem::query()
            ->where('task_id', $task->id)
            ->where('status', ScheduleItem::STATUS_PLANNED)
            ->update(['status' => ScheduleItem::STATUS_DONE]);
    }

    private function scheduleDateForTask(Task $task): string
    {
        if ($task->start_date !== null) {
            return $task->start_date->toDateString();
        }

        if ($task->due_date !== null) {
            return $task->due_date->toDateString();
        }

        return now()->toDateString();
    }

    private function taskScheduleDescription(Task $task): string
    {
        return 'Task: '.$task->title;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function nextFreeSlot(int $userId, string $date): array
    {
        $occupied = ScheduleItem::query()
            ->where('user_id', $userId)
            ->whereDate('date', $date)
            ->get(['start_time', 'end_time']);

        foreach ([60, 30, 15] as $duration) {
            for ($minute = 9 * 60; $minute + $duration < 24 * 60; $minute += 15) {
                $cursor = Carbon::createFromTime(0)->addMinutes($minute);
                $start = $cursor->format('H:i:s');
                $end = $cursor->addMinutes($duration)->format('H:i:s');
                if (! $occupied->contains(fn ($item) => $this->normalizeTime($item->start_time) < $end
                    && $this->normalizeTime($item->end_time) > $start)) {
                    return [$start, $end];
                }
            }
        }

        throw ValidationException::withMessages(['date' => 'No free slot remains on '.$date.'. Free up a schedule block first.']);
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
