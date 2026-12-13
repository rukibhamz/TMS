<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Policies\Concerns\ChecksOpenPeriod;

class TaskPolicy
{
    use ChecksOpenPeriod;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        $task->loadMissing(['assignee', 'programme']);

        if ($user->hasRole('hod') && $user->department_id !== null) {
            if ((int) $task->assignee?->department_id === (int) $user->department_id) {
                return true;
            }

            return $task->programme_id !== null
                && (int) $task->programme?->department_id === (int) $user->department_id;
        }

        // Staff (and any non-HOD role without elevated access) may only see assigned tasks.
        return (int) $task->assignee_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'staff']);
    }

    public function update(User $user, Task $task): bool
    {
        if (! $this->taskPeriodIsOpen($task)) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        $task->loadMissing(['assignee', 'programme']);

        if ($user->hasRole('hod')) {
            if ($user->department_id !== null
                && (int) $task->assignee?->department_id === (int) $user->department_id) {
                return true;
            }

            return $user->department_id !== null
                && $task->programme_id !== null
                && (int) $task->programme?->department_id === (int) $user->department_id;
        }

        return (int) $task->assignee_id === (int) $user->id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function complete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function requestExtension(User $user, Task $task): bool
    {
        if (! $this->taskPeriodIsOpen($task)) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ((int) $task->assignee_id === (int) $user->id) {
            return true;
        }

        if ($user->hasRole('hod')) {
            $task->loadMissing('assignee');

            return $user->department_id !== null
                && (int) $task->assignee?->department_id === (int) $user->department_id;
        }

        return false;
    }
}