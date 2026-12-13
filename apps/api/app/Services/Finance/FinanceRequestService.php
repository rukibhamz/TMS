<?php

namespace App\Services\Finance;

use App\Models\FinanceRequest;
use App\Models\InAppNotification;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStep;
use App\Services\Notifications\NotificationService;
use App\Services\Workflow\WorkflowService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinanceRequestService
{
    public function __construct(
        private readonly WorkflowService $workflowService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createDraft(User $actor, array $attributes): FinanceRequest
    {
        if ($actor->department_id === null && ! $actor->hasRole('admin')) {
            throw new InvalidArgumentException('Requester must belong to a department.');
        }

        return FinanceRequest::query()->create([
            'requester_id' => $actor->id,
            'department_id' => $attributes['department_id'] ?? $actor->department_id,
            'title' => $attributes['title'],
            'description' => $attributes['description'] ?? null,
            'amount' => $attributes['amount'],
            'currency' => $attributes['currency'] ?? 'NGN',
            'category' => $attributes['category'] ?? null,
            'status' => FinanceRequest::STATUS_DRAFT,
        ]);
    }

    public function submit(FinanceRequest $request, User $actor): FinanceRequest
    {
        if ((int) $request->requester_id !== (int) $actor->id && ! $actor->hasRole('admin')) {
            abort(403, 'Only the requester can submit this finance request.');
        }

        if ($request->status !== FinanceRequest::STATUS_DRAFT) {
            throw new InvalidArgumentException('Only draft requests can be submitted.');
        }

        WorkflowDefinition::query()
            ->where('key', WorkflowDefinition::KEY_FINANCE_REQUEST)
            ->firstOrFail();

        return DB::transaction(function () use ($request): FinanceRequest {
            $instance = $this->workflowService->start(
                WorkflowDefinition::KEY_FINANCE_REQUEST,
                $request,
                ['amount' => (string) $request->amount],
            );

            $request->workflow_instance_id = $instance->id;
            $request->status = FinanceRequest::STATUS_PENDING;
            $request->submitted_at = Carbon::now();
            $request->save();

            $fresh = $request->fresh(['workflowInstance.steps', 'requester', 'department', 'evidence']) ?? $request;
            $this->notifyDepartmentHods($fresh, InAppNotification::TYPE_FINANCE_SUBMITTED);

            return $fresh;
        });
    }

    public function act(FinanceRequest $request, User $actor, string $action, ?string $comment = null): FinanceRequest
    {
        if ($request->status !== FinanceRequest::STATUS_PENDING || $request->workflow_instance_id === null) {
            throw new InvalidArgumentException('Finance request is not awaiting approval.');
        }

        $instance = WorkflowInstance::query()
            ->with('steps')
            ->whereKey($request->workflow_instance_id)
            ->firstOrFail();
        $step = $this->workflowService->currentStep($instance);
        if ($step === null) {
            throw new InvalidArgumentException('No pending workflow step.');
        }

        return DB::transaction(function () use ($request, $instance, $step, $actor, $action, $comment): FinanceRequest {
            $this->workflowService->act($instance, $step, $actor, $action, $comment);

            if ($action === 'reject') {
                $request->status = FinanceRequest::STATUS_REJECTED;
                $request->resolved_at = Carbon::now();
                $request->save();

                $fresh = $request->fresh(['workflowInstance.steps', 'requester', 'department', 'evidence']) ?? $request;
                $this->notifyRequester($fresh, InAppNotification::TYPE_FINANCE_REJECTED);

                return $fresh;
            }

            $instance->refresh();
            $stillPending = $instance->steps()
                ->where('status', WorkflowStep::STATUS_PENDING)
                ->exists();

            if (! $stillPending) {
                $request->status = FinanceRequest::STATUS_APPROVED;
                $request->resolved_at = Carbon::now();
                $request->save();

                $fresh = $request->fresh(['workflowInstance.steps', 'requester', 'department', 'evidence']) ?? $request;
                $this->notifyRequester($fresh, InAppNotification::TYPE_FINANCE_APPROVED);

                return $fresh;
            }

            $fresh = $request->fresh(['workflowInstance.steps', 'requester', 'department', 'evidence']) ?? $request;
            if ($step->step_key === 'hod') {
                $this->notifyFinanceUsers($fresh, InAppNotification::TYPE_FINANCE_NEEDS_FINANCE);
            }

            return $fresh;
        });
    }

    private function notifyRequester(FinanceRequest $request, string $type): void
    {
        $requester = $request->requester ?? User::query()->find($request->requester_id);
        if ($requester === null) {
            return;
        }

        $this->notificationService->notify($requester, $type, $this->payload($request));
    }

    private function notifyDepartmentHods(FinanceRequest $request, string $type): void
    {
        $hods = User::query()
            ->role('hod')
            ->where('department_id', $request->department_id)
            ->get();

        foreach ($hods as $hod) {
            $this->notificationService->notify($hod, $type, $this->payload($request));
        }
    }

    private function notifyFinanceUsers(FinanceRequest $request, string $type): void
    {
        $users = User::query()->role('finance')->get();

        foreach ($users as $user) {
            $this->notificationService->notify($user, $type, $this->payload($request));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FinanceRequest $request): array
    {
        return [
            'finance_request_id' => $request->id,
            'title' => $request->title,
            'amount' => (string) $request->amount,
            'currency' => $request->currency,
            'status' => $request->status,
        ];
    }
}
