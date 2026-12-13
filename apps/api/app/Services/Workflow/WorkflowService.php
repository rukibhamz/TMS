<?php

namespace App\Services\Workflow;

use App\Models\ExtensionRequest;
use App\Models\FinanceRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowAction;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WorkflowService
{
    /**
     * @param  array<string, mixed>  $context  e.g. ['amount' => '1500.00']
     */
    public function start(string $definitionKey, Model $subject, array $context = []): WorkflowInstance
    {
        $definition = WorkflowDefinition::query()->where('key', $definitionKey)->firstOrFail();

        return DB::transaction(function () use ($definition, $subject, $context): WorkflowInstance {
            $instance = WorkflowInstance::query()->create([
                'definition_id' => $definition->id,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'status' => WorkflowInstance::STATUS_OPEN,
            ]);

            $steps = $definition->config['steps'] ?? [['key' => WorkflowStep::STEP_HOD]];
            $amount = isset($context['amount']) ? (string) $context['amount'] : null;

            foreach ($steps as $stepConfig) {
                $minAmount = isset($stepConfig['min_amount']) ? (string) $stepConfig['min_amount'] : null;
                if ($minAmount !== null && $amount !== null && bccomp($amount, $minAmount, 2) < 0) {
                    continue;
                }

                WorkflowStep::query()->create([
                    'instance_id' => $instance->id,
                    'step_key' => $stepConfig['key'],
                    'status' => WorkflowStep::STATUS_PENDING,
                ]);
            }

            if ($instance->steps()->count() === 0) {
                WorkflowStep::query()->create([
                    'instance_id' => $instance->id,
                    'step_key' => WorkflowStep::STEP_HOD,
                    'status' => WorkflowStep::STATUS_PENDING,
                ]);
            }

            return $instance->load('steps');
        });
    }

    public function currentStep(WorkflowInstance $instance): ?WorkflowStep
    {
        return $instance->steps()
            ->where('status', WorkflowStep::STATUS_PENDING)
            ->orderBy('id')
            ->first();
    }

    public function act(
        WorkflowInstance $instance,
        WorkflowStep $step,
        User $actor,
        string $action,
        ?string $comment = null,
    ): WorkflowStep {
        if ($step->instance_id !== $instance->id) {
            throw new InvalidArgumentException('Step does not belong to this workflow instance.');
        }

        if ($step->status !== WorkflowStep::STATUS_PENDING) {
            throw new InvalidArgumentException('Step has already been acted on.');
        }

        $current = $this->currentStep($instance);
        if ($current === null || (int) $current->id !== (int) $step->id) {
            throw new InvalidArgumentException('This is not the current pending workflow step.');
        }

        if (! in_array($action, ['approve', 'reject'], true)) {
            throw new InvalidArgumentException('Invalid workflow action.');
        }

        $this->assertCanActOnStep($instance, $step, $actor);

        return DB::transaction(function () use ($instance, $step, $actor, $action, $comment): WorkflowStep {
            $stepStatus = $action === 'approve'
                ? WorkflowStep::STATUS_APPROVED
                : WorkflowStep::STATUS_REJECTED;

            $step->status = $stepStatus;
            $step->acted_by = $actor->id;
            $step->acted_at = Carbon::now();
            $step->comment = $comment;
            $step->save();

            WorkflowAction::query()->create([
                'step_id' => $step->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'comment' => $comment,
            ]);

            if ($action === 'reject') {
                $instance->status = WorkflowInstance::STATUS_COMPLETED;
                $instance->save();

                return $step->fresh() ?? $step;
            }

            $remaining = $instance->steps()
                ->where('status', WorkflowStep::STATUS_PENDING)
                ->exists();

            if (! $remaining) {
                $instance->status = WorkflowInstance::STATUS_COMPLETED;
                $instance->save();
            }

            return $step->fresh() ?? $step;
        });
    }

    public function assertCanActOnInstance(WorkflowInstance $instance, User $actor): void
    {
        $step = $this->currentStep($instance);
        if ($step === null) {
            abort(403, 'No pending workflow step.');
        }

        $this->assertCanActOnStep($instance, $step, $actor);
    }

    public function assertCanActOnStep(WorkflowInstance $instance, WorkflowStep $step, User $actor): void
    {
        if ($actor->hasRole('admin')) {
            return;
        }

        $subject = $this->resolveSubject($instance);

        if ($subject instanceof ExtensionRequest) {
            $subject->loadMissing('task.assignee');

            if ($step->step_key === WorkflowStep::STEP_HOD
                && $this->isHodOfAssigneeDepartment($actor, $subject->task)) {
                return;
            }
        }

        if ($subject instanceof FinanceRequest) {
            if ($step->step_key === WorkflowStep::STEP_HOD
                && $actor->hasRole('hod')
                && $actor->department_id !== null
                && (int) $actor->department_id === (int) $subject->department_id) {
                return;
            }

            if ($step->step_key === WorkflowStep::STEP_FINANCE && $actor->hasRole('finance')) {
                return;
            }
        }

        abort(403, 'You are not allowed to act on this workflow.');
    }

    public function isHodOfAssigneeDepartment(User $user, Task $task): bool
    {
        if (! $user->hasRole('hod')) {
            return false;
        }

        $task->loadMissing('assignee');

        if ($user->department_id === null || $task->assignee?->department_id === null) {
            return false;
        }

        return (int) $user->department_id === (int) $task->assignee->department_id;
    }

    private function resolveSubject(WorkflowInstance $instance): ?Model
    {
        $class = $instance->subject_type;

        if (! class_exists($class)) {
            return null;
        }

        /** @var Model|null $subject */
        $subject = $class::query()->find($instance->subject_id);

        return $subject;
    }
}
