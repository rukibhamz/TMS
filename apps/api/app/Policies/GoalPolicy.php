<?php

namespace App\Policies;

use App\Models\Goal;
use App\Models\User;
use App\Policies\Concerns\ChecksOpenPeriod;

class GoalPolicy
{
    use ChecksOpenPeriod;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Goal $goal): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        if ($user->hasRole('hod') && $user->department_id !== null) {
            return ($goal->department_id === null && $goal->level === Goal::LEVEL_ORGANIZATION)
                || (int) $goal->department_id === (int) $user->department_id;
        }

        return (int) $goal->owner_user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'executive']);
    }

    public function update(User $user, Goal $goal): bool
    {
        if (! $this->goalPeriodIsOpen($goal)) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('hod') && $user->department_id !== null) {
            return $goal->department_id !== null
                && (int) $goal->department_id === (int) $user->department_id;
        }

        return (int) $goal->owner_user_id === (int) $user->id;
    }

    public function delete(User $user, Goal $goal): bool
    {
        return $this->update($user, $goal);
    }

    public function manageProgressOverride(User $user, Goal $goal): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'executive']) && $this->update($user, $goal);
    }
}
