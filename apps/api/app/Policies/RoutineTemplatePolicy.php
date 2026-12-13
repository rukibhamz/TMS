<?php

namespace App\Policies;

use App\Models\RoutineTemplate;
use App\Models\User;

class RoutineTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, RoutineTemplate $routineTemplate): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id === $routineTemplate->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasRole('hod');
    }

    public function update(User $user, RoutineTemplate $routineTemplate): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id === $routineTemplate->department_id;
    }

    public function delete(User $user, RoutineTemplate $routineTemplate): bool
    {
        return $this->update($user, $routineTemplate);
    }
}