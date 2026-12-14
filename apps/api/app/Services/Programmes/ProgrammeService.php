<?php

namespace App\Services\Programmes;

use App\Models\ExtensionRequest;
use App\Models\Programme;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\TemplateItem;
use App\Models\User;
use App\Services\Schedule\ScheduleService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProgrammeService
{
    public function __construct(private readonly ScheduleService $scheduleService) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Programme
    {
        $attributes = $this->normalizeDateStatus($attributes);

        return Programme::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Programme $programme, array $attributes, User $actor): Programme
    {
        $previousStart = $programme->start_date?->toDateString();
        $attributes = $this->normalizeDateStatus($attributes, $programme);

        return DB::transaction(function () use ($programme, $attributes, $actor, $previousStart): Programme {
            $programme->fill($attributes);
            $programme->save();

            $newStart = $programme->start_date?->toDateString();

            if ($newStart !== null && $newStart !== $previousStart) {
                if ($programme->tasks()->exists()) {
                    $this->recalculateDueDates($programme, $actor);
                } elseif ($programme->template_id !== null) {
                    $this->generateTasks($programme, $actor);
                }
            }

            return $programme->fresh(['template', 'department']) ?? $programme;
        });
    }

    public function generateTasks(Programme $programme, User $actor): int
    {
        if (! $programme->hasDateSet() || $programme->start_date === null) {
            throw new InvalidArgumentException('Programme start date must be set before generating tasks.');
        }

        if ($programme->template_id === null) {
            throw new InvalidArgumentException('Programme has no template to generate from.');
        }

        $programme->loadMissing(['template.items']);

        $items = TemplateItem::query()
            ->where('template_id', $programme->template_id)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return 0;
        }

        $created = 0;

        DB::transaction(function () use ($programme, $actor, $items, &$created): void {
            foreach ($items as $item) {
                $existing = Task::query()
                    ->where('programme_id', $programme->id)
                    ->where('ref', $item->ref)
                    ->exists();

                if ($existing) {
                    continue;
                }

                $due = $programme->start_date->copy()->addDays($item->offset_days);

                $task = Task::query()->create([
                    'goal_id' => null,
                    'programme_id' => $programme->id,
                    'template_item_id' => $item->id,
                    'ref' => $item->ref,
                    'phase_id' => $item->phase_id,
                    'area_key' => $item->area_key,
                    'owner_role' => $item->owner_role,
                    'assignee_id' => null,
                    'created_by' => $actor->id,
                    'title' => $item->title,
                    'priority' => Task::PRIORITY_MEDIUM,
                    'status' => Task::STATUS_NOT_STARTED,
                    'baseline_due_date' => $due,
                    'due_date' => $due,
                ]);

                TaskEvent::query()->create([
                    'task_id' => $task->id,
                    'actor_id' => $actor->id,
                    'type' => TaskEvent::TYPE_CREATED,
                    'new_value' => [
                        'programme_id' => $programme->id,
                        'ref' => $item->ref,
                        'due_date' => $due->toDateString(),
                    ],
                ]);

                $created++;
            }
        });

        return $created;
    }

    public function recalculateDueDates(Programme $programme, User $actor): int
    {
        if ($programme->start_date === null) {
            throw new InvalidArgumentException('Programme start date is required to recalculate.');
        }

        $updated = 0;

        $tasks = Task::query()
            ->where('programme_id', $programme->id)
            ->with('templateItem')
            ->get();

        foreach ($tasks as $task) {
            if ($task->status === Task::STATUS_DONE) {
                continue;
            }

            $hasApprovedExtension = $task->extensionRequests()
                ->where('status', ExtensionRequest::STATUS_APPROVED)
                ->exists();

            if ($hasApprovedExtension) {
                continue;
            }

            $offset = $task->templateItem?->offset_days;
            if ($offset === null && $task->template_item_id === null) {
                continue;
            }

            $offset ??= 0;
            $newDue = $programme->start_date->copy()->addDays($offset);
            $oldDue = $task->due_date->toDateString();
            $oldBaseline = $task->baseline_due_date->toDateString();

            if ($oldDue === $newDue->toDateString() && $oldBaseline === $newDue->toDateString()) {
                continue;
            }

            // Programme date change resets plan dates for open, non-extended items.
            $task->baseline_due_date = $newDue;
            $task->due_date = $newDue;
            $task->save();
            if ($task->assignee_id !== null && $task->start_date === null) {
                $this->scheduleService->syncTaskAssignment($task);
            }

            TaskEvent::query()->create([
                'task_id' => $task->id,
                'actor_id' => $actor->id,
                'type' => TaskEvent::TYPE_DUE_DATE_CHANGED,
                'old_value' => [
                    'due_date' => $oldDue,
                    'baseline_due_date' => $oldBaseline,
                ],
                'new_value' => [
                    'due_date' => $newDue->toDateString(),
                    'baseline_due_date' => $newDue->toDateString(),
                    'reason' => 'programme_date_changed',
                ],
            ]);

            $updated++;
        }

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeDateStatus(array $attributes, ?Programme $existing = null): array
    {
        $start = array_key_exists('start_date', $attributes) ? $attributes['start_date'] : $existing?->start_date;

        if ($start instanceof Carbon) {
            $hasStart = true;
        } else {
            $hasStart = filled($start);
        }

        if (array_key_exists('start_date', $attributes) || $existing === null) {
            $attributes['date_status'] = $hasStart ? Programme::DATE_SET : Programme::DATE_TO_BE_SET;
        }

        return $attributes;
    }
}
