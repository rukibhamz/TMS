<?php

namespace App\Policies;

use App\Models\FinanceRequest;
use App\Models\User;

class FinanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['staff', 'hod', 'finance', 'admin', 'executive', 'hr']);
    }

    public function view(User $user, FinanceRequest $financeRequest): bool
    {
        if ($user->hasAnyRole(['admin', 'finance', 'executive', 'hr'])) {
            return true;
        }

        if ((int) $financeRequest->requester_id === (int) $user->id) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && (int) $user->department_id === (int) $financeRequest->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['staff', 'hod', 'admin']);
    }

    public function update(User $user, FinanceRequest $financeRequest): bool
    {
        if ($financeRequest->status !== FinanceRequest::STATUS_DRAFT) {
            return false;
        }

        return (int) $financeRequest->requester_id === (int) $user->id || $user->hasRole('admin');
    }

    public function submit(User $user, FinanceRequest $financeRequest): bool
    {
        return $this->update($user, $financeRequest);
    }

    public function act(User $user, FinanceRequest $financeRequest): bool
    {
        if ($financeRequest->status !== FinanceRequest::STATUS_PENDING) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        $financeRequest->loadMissing('workflowInstance.steps');
        $step = $financeRequest->workflowInstance?->steps
            ->where('status', 'pending')
            ->sortBy('id')
            ->first();

        if ($step === null) {
            return false;
        }

        if ($step->step_key === 'hod') {
            return $user->hasRole('hod')
                && $user->department_id !== null
                && (int) $user->department_id === (int) $financeRequest->department_id;
        }

        if ($step->step_key === 'finance') {
            return $user->hasRole('finance');
        }

        return false;
    }
}
