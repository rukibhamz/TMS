<?php

namespace App\Console\Commands;

use App\Models\InAppNotification;
use App\Models\Task;
use App\Services\Notifications\NotificationService;
use App\Services\Routines\WorkingDays;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class NotifyDueTasks extends Command
{
    protected $signature = 'tasks:notify-due';

    protected $description = 'Notify assignees about tasks due within three working days or overdue';

    public function handle(WorkingDays $workingDays, NotificationService $notificationService): int
    {
        $today = Carbon::today();

        $tasks = Task::query()
            ->where('status', '!=', Task::STATUS_DONE)
            ->with('assignee')
            ->get();

        foreach ($tasks as $task) {
            $due = $task->due_date->copy()->startOfDay();
            $type = null;

            if ($due->lt($today)) {
                $type = InAppNotification::TYPE_TASK_OVERDUE;
            } elseif ($this->workingDaysUntil($today, $due, $workingDays) <= 3) {
                $type = InAppNotification::TYPE_TASK_DUE;
            }

            if ($type === null || $task->assignee === null) {
                continue;
            }

            if ($this->alreadyNotifiedToday($task->assignee->id, $type, $task->id, $today)) {
                continue;
            }

            $notificationService->notify($task->assignee, $type, [
                'task_id' => $task->id,
                'due_date' => $task->due_date->toDateString(),
                'date' => $today->toDateString(),
            ]);
        }

        return self::SUCCESS;
    }

    private function workingDaysUntil(Carbon $from, Carbon $due, WorkingDays $workingDays): int
    {
        $count = 0;
        $cursor = $from->copy();

        while ($cursor->lte($due)) {
            if ($workingDays->isWorkingDay($cursor)) {
                $count++;
            }

            $cursor->addDay();
        }

        return $count;
    }

    private function alreadyNotifiedToday(int $userId, string $type, int $taskId, Carbon $today): bool
    {
        $dateString = $today->toDateString();

        return InAppNotification::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('payload->task_id', $taskId)
            ->where(function ($query) use ($dateString): void {
                $query->whereNull('read_at')
                    ->orWhere('payload->date', $dateString);
            })
            ->exists();
    }
}