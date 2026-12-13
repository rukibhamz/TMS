<?php

namespace App\Policies;

use App\Models\AppraisalCycle;
use App\Models\User;

class AppraisalCyclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr', 'hod', 'executive', 'staff']);
    }

    public function view(User $user, AppraisalCycle $cycle): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr']);
    }

    public function update(User $user, AppraisalCycle $cycle): bool
    {
        $cycle->loadMissing('period');

        if ($user->hasAnyRole(['admin', 'hr'])) {
            return $cycle->period?->isClosed() !== true;
        }

        return false;
    }

    public function delete(User $user, AppraisalCycle $cycle): bool
    {
        return $user->hasAnyRole(['admin', 'hr']) && $cycle->status === AppraisalCycle::STATUS_DRAFT;
    }

    public function open(User $user, AppraisalCycle $cycle): bool
    {
        return $user->hasAnyRole(['admin', 'hr']);
    }
}