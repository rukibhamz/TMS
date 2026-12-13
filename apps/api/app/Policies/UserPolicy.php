<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod']);
    }

    public function view(User $user, User $model): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->id === $model->id) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && $user->department_id === $model->department_id;
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole('admin');
    }
}