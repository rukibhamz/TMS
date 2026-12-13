<?php

namespace App\Policies;

use App\Models\RoutineCheck;
use App\Models\User;

class RoutineCheckPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RoutineCheck $routineCheck): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($routineCheck->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('hod')) {
            $routineCheck->loadMissing('template');

            return $user->department_id === $routineCheck->template->department_id;
        }

        return false;
    }

    public function viewDepartment(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod']);
    }

    public function viewHistory(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'executive', 'hr'])
            || $user->department_id !== null;
    }

    public function complete(User $user, RoutineCheck $routineCheck): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $routineCheck->user_id === $user->id;
    }

    public function skip(User $user, RoutineCheck $routineCheck): bool
    {
        return $this->complete($user, $routineCheck);
    }
}