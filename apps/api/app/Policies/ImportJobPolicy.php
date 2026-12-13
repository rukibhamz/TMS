<?php

namespace App\Policies;

use App\Models\ImportJob;
use App\Models\User;

class ImportJobPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod') && $user->department_id !== null;
    }

    public function view(User $user, ImportJob $importJob): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && (int) $user->department_id === (int) $importJob->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasRole('hod');
    }

    public function preview(User $user, ImportJob $importJob): bool
    {
        return $this->view($user, $importJob);
    }

    public function commit(User $user, ImportJob $importJob): bool
    {
        return $this->view($user, $importJob);
    }
}