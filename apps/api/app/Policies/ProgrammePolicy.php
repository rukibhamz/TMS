<?php

namespace App\Policies;

use App\Models\Programme;
use App\Models\User;

class ProgrammePolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, Programme $programme): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null
            && (int) $user->department_id === (int) $programme->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasRole('hod');
    }

    public function update(User $user, Programme $programme): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && (int) $user->department_id === (int) $programme->department_id;
    }

    public function delete(User $user, Programme $programme): bool
    {
        return $this->update($user, $programme);
    }
}