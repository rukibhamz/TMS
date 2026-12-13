<?php

namespace App\Policies\Concerns;

use App\Models\Programme;
use App\Models\User;

trait ChecksProgrammeDepartment
{
    protected function userCanReadProgramme(User $user, Programme $programme): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null
            && (int) $user->department_id === (int) $programme->department_id;
    }

    protected function userCanManageProgrammeDepartment(User $user, Programme $programme): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && (int) $user->department_id === (int) $programme->department_id;
    }
}