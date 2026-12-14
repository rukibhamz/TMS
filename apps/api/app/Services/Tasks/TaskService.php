<?php

namespace App\Services\Tasks;

use App\Models\InAppNotification;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Services\Schedule\ScheduleService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TaskService
{
    public const LATENESS_ON_TIME = 'on_time';

    public const LATENESS_LATE = 'late';

    public const LATENESS_LATE_EXTENSION_APPROVED = 'late_extension_approved';

    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $actor): Task
    {
        if (! isset($attributes['due_date'])) {
            throw new InvalidArgumentException('due_date is required.');
        }

        $attributes['baseline_due_date'] = $attributes['due_date'];
        $attributes['created_by'] = $attributes['created_by'] ?? $actor->id;

        return DB::transaction(function () use ($attributes, $actor): Task {
            $task = Task::query()->create($attributes);

            TaskEvent::query()->create([
                'task_id' => $task->id,
                'actor_id' => $actor->id,
                'type' => TaskEvent::TYPE_CREATED,
                'new_value' => $task->only([
                    'title', 'due_date', 'baseline_due_date', 'assignee_id', 'goal_id', 'bucket_id',
                ]),
            ]);

            if ($task->assignee_id !== null) {
                $this->scheduleService->syncTaskAssignment($task);
                $this->notifyAssignee($task, $actor);
            }

            return $task->fresh() ?? $task;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Task $task, array $attributes, User $actor): Task
    {
        if (array_key_exists('due_date', $attributes)) {
            throw new InvalidArgumentException('due_date cannot be changed directly; request an extension.');
        }

        if (array_key_exists('baseline_due_date', $attributes)) {
            throw new InvalidArgumentException('baseline_due_date is immutable.');
        }

        if (($attributes['status'] ?? null) === Task::STATUS_DONE) {
            unset($attributes['status']);

            return DB::transaction(function () use ($task, $attributes, $actor): Task {
                if ($attributes !== []) {
                    $task = $this->update($task, $attributes, $actor);
                }

                return $this->complete($task, $actor)['task'];
            });
        }

        $previousAssigneeId = $task->assignee_id;
        if (isset($attributes['status']) && $task->isComplete()) {
            $attributes['completed_at'] = null;
        }
        $changes = [];

        foreach ($attributes as $field => $value) {
            if (! in_array($field, $task->getFillable(), true)) {
                continue;
            }

            $current = $task->getAttribute($field);

            if ($field === 'start_date' || $field === 'completed_at') {
                $currentString = $current instanceof Carbon ? $current->toDateString() : $current;
                $newString = $value instanceof Carbon ? $value->toDateString() : $value;
            } else {
                $currentString = $current === null ? null : (string) $current;
                $newString = $value === null ? null : (string) $value;
            }

            if ($currentString !== $newString) {
                $changes[$field] = ['old' => $currentString, 'new' => $newString];
            }
        }

        return DB::transaction(function () use ($task, $attributes, $actor, $changes, $previousAssigneeId): Task {
            $task->fill($attributes);
            $task->save();

            if ($changes !== []) {
                foreach ($changes as $field => $delta) {
                    TaskEvent::query()->create([
                        'task_id' => $task->id,
                        'actor_id' => $actor->id,
                        'type' => TaskEvent::TYPE_UPDATED,
                        'old_value' => [$field => $delta['old']],
                        'new_value' => [$field => $delta['new']],
                    ]);
                }
            }

            if (array_key_exists('assignee_id', $changes)
                || array_key_exists('start_date', $changes)
                || array_key_exists('title', $changes)
                || array_key_exists('status', $changes)) {
                $this->scheduleService->syncTaskAssignment(
                    $task->fresh() ?? $task,
                    $previousAssigneeId !== null ? (int) $previousAssigneeId : null,
                );
            }
            if (isset($changes['assignee_id'])) {
                $this->notifyAssignee($task->fresh(), $actor);
            }

            return $task->fresh() ?? $task;
        });
    }

    /**
     * @return array{task: Task, lateness: string}
     */
    public function complete(Task $task, User $actor, ?Carbon $completedAt = null): array
    {
        $completedAt ??= now();

        return DB::transaction(function () use ($task, $actor, $completedAt): array {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            if ($task->isComplete() && $task->completed_at !== null) {
                return ['task' => $task, 'lateness' => $this->determineLateness($task, $task->completed_at)];
            }

            $task->status = Task::STATUS_DONE;
            $task->completed_at = $completedAt;
            $task->save();

            $lateness = $this->determineLateness($task, $completedAt);

            TaskEvent::query()->create([
                'task_id' => $task->id,
                'actor_id' => $actor->id,
                'type' => TaskEvent::TYPE_COMPLETED,
                'new_value' => [
                    'completed_at' => $completedAt->toIso8601String(),
                    'lateness' => $lateness,
                ],
            ]);

            $this->scheduleService->markTaskScheduleDone($task);

            return ['task' => $task->fresh() ?? $task, 'lateness' => $lateness];
        });
    }

    public function changeDueDate(Task $task, User $actor, Carbon $newDueDate, string $eventType = TaskEvent::TYPE_DUE_DATE_CHANGED): Task
    {
        $old = $task->due_date->toDateString();

        return DB::transaction(function () use ($task, $actor, $newDueDate, $old, $eventType): Task {
            $task->due_date = $newDueDate;
            $task->save();

            TaskEvent::query()->create([
                'task_id' => $task->id,
                'actor_id' => $actor->id,
                'type' => $eventType,
                'old_value' => ['due_date' => $old],
                'new_value' => ['due_date' => $newDueDate->toDateString()],
            ]);

            if ($task->assignee_id !== null && $task->start_date === null) {
                $this->scheduleService->syncTaskAssignment($task->fresh() ?? $task);
            }

            return $task->fresh() ?? $task;
        });
    }

    private function notifyAssignee(Task $task, User $actor): void
    {
        if ($task->assignee_id && $task->assignee_id !== $actor->id && $task->assignee) {
            $this->notifications->notify($task->assignee, InAppNotification::TYPE_TASK_ASSIGNED, [
                'task_id' => $task->id,
                'title' => $task->title,
            ]);
        }
    }

    private function determineLateness(Task $task, Carbon $completedAt): string
    {
        if (! $task->baseline_due_date || ! $task->due_date) {
            return self::LATENESS_ON_TIME;
        }

        $completedDate = $completedAt->toDateString();
        $baseline = $task->baseline_due_date->toDateString();
        $due = $task->due_date->toDateString();

        if ($completedDate <= $baseline) {
            return self::LATENESS_ON_TIME;
        }

        if ($due > $baseline && $completedDate <= $due) {
            return self::LATENESS_LATE_EXTENSION_APPROVED;
        }

        return self::LATENESS_LATE;
    }
}
