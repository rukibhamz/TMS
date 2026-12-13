<?php

namespace App\Policies;

use App\Models\TaskBucket;
use App\Models\User;

class TaskBucketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TaskBucket $bucket): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null
            && (int) $bucket->department_id === (int) $user->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod']);
    }

    public function update(User $user, TaskBucket $bucket): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && (int) $bucket->department_id === (int) $user->department_id;
    }

    public function delete(User $user, TaskBucket $bucket): bool
    {
        return $this->update($user, $bucket);
    }
}
