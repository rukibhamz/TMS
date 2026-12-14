<?php

namespace App\Services\Tasks;

use App\Models\ExtensionRequest;
use App\Models\InAppNotification;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStep;
use App\Services\Notifications\NotificationService;
use App\Services\Workflow\WorkflowService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExtensionRequestService
{
    public function __construct(
        private readonly WorkflowService $workflowService,
        private readonly TaskService $taskService,
        private readonly NotificationService $notificationService,
    ) {}

    public function request(Task $task, User $requester, Carbon $newDueDate, string $reason): ExtensionRequest
    {
        WorkflowDefinition::query()
            ->where('key', WorkflowDefinition::KEY_TASK_EXTENSION)
            ->firstOrFail();

        return DB::transaction(function () use ($task, $requester, $newDueDate, $reason): ExtensionRequest {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            if ($task->isComplete() || ! $task->countsTowardReadiness() || ! $task->assignee_id || ! $task->due_date
                || $newDueDate->toDateString() <= $task->due_date->toDateString()) {
                throw ValidationException::withMessages(['new_due_date' => 'Choose a later date for an open assigned task.']);
            }
            if ($task->extensionRequests()->where('status', ExtensionRequest::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages(['task' => 'An extension is already awaiting approval.']);
            }

            $extension = ExtensionRequest::query()->create([
                'task_id' => $task->id,
                'requested_by' => $requester->id,
                'old_due_date' => $task->due_date,
                'new_due_date' => $newDueDate,
                'reason' => $reason,
                'status' => ExtensionRequest::STATUS_PENDING,
            ]);

            $instance = $this->workflowService->start(WorkflowDefinition::KEY_TASK_EXTENSION, $extension);

            $extension->workflow_instance_id = $instance->id;
            $extension->save();

            return $extension->load('workflowInstance.steps');
        });
    }

    public function approve(ExtensionRequest $extension, User $actor, ?string $comment = null): ExtensionRequest
    {
        return $this->resolveExtension($extension, $actor, 'approve', $comment, function () use ($extension, $actor): void {
            $task = $extension->task;
            $this->taskService->changeDueDate($task, $actor, $extension->new_due_date);

            $extension->status = ExtensionRequest::STATUS_APPROVED;
            $extension->save();

            $this->notificationService->notify(
                $extension->requester,
                InAppNotification::TYPE_EXTENSION_APPROVED,
                [
                    'task_id' => $task->id,
                    'extension_request_id' => $extension->id,
                    'new_due_date' => $extension->new_due_date->toDateString(),
                ],
            );
        });
    }

    public function reject(ExtensionRequest $extension, User $actor, ?string $comment = null): ExtensionRequest
    {
        return $this->resolveExtension($extension, $actor, 'reject', $comment, function () use ($extension): void {
            $extension->status = ExtensionRequest::STATUS_REJECTED;
            $extension->save();

            $task = $extension->task;

            $this->notificationService->notify(
                $extension->requester,
                InAppNotification::TYPE_EXTENSION_REJECTED,
                [
                    'task_id' => $task->id,
                    'extension_request_id' => $extension->id,
                ],
            );
        });
    }

    /**
     * @param  callable(): void  $afterAct
     */
    private function resolveExtension(
        ExtensionRequest $extension,
        User $actor,
        string $action,
        ?string $comment,
        callable $afterAct,
    ): ExtensionRequest {
        if ($extension->status !== ExtensionRequest::STATUS_PENDING) {
            throw ValidationException::withMessages(['status' => 'Extension request is not pending.']);
        }

        $extension->loadMissing('task.assignee', 'workflowInstance.steps');

        $instance = $extension->workflowInstance;

        if ($instance === null) {
            throw ValidationException::withMessages(['status' => 'Workflow instance missing.']);
        }

        /** @var WorkflowStep|null $pendingStep */
        $pendingStep = $instance->steps->firstWhere('status', WorkflowStep::STATUS_PENDING);

        if ($pendingStep === null) {
            throw ValidationException::withMessages(['status' => 'No pending workflow step.']);
        }

        return DB::transaction(function () use ($extension, $instance, $pendingStep, $actor, $action, $comment, $afterAct): ExtensionRequest {
            $task = Task::query()->lockForUpdate()->findOrFail($extension->task_id);
            $extension->setRelation('task', $task);
            if ($extension->fresh()->status !== ExtensionRequest::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => 'This request has already been decided.']);
            }
            if ($action === 'approve' && ($task->isComplete() || ! $task->countsTowardReadiness()
                || ! $task->assignee_id || $task->goal?->period?->isClosed()
                || ! $task->due_date?->isSameDay($extension->old_due_date))) {
                throw ValidationException::withMessages(['task' => 'The task or its due date changed. Reject this outdated request.']);
            }

            $this->workflowService->act($instance, $pendingStep, $actor, $action, $comment);
            $afterAct();

            return $extension->fresh(['task', 'workflowInstance.steps']);
        });
    }
}
