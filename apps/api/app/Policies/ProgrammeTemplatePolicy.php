<?php

namespace App\Policies;

use App\Models\ProgrammeTemplate;
use App\Models\User;

class ProgrammeTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, ProgrammeTemplate $programmeTemplate): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id === $programmeTemplate->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasRole('hod');
    }

    public function update(User $user, ProgrammeTemplate $programmeTemplate): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id === $programmeTemplate->department_id;
    }

    public function delete(User $user, ProgrammeTemplate $programmeTemplate): bool
    {
        return $this->update($user, $programmeTemplate);
    }
}