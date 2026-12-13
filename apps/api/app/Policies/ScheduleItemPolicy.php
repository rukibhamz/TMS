<?php

namespace App\Policies;

use App\Models\ScheduleItem;
use App\Models\User;

class ScheduleItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ScheduleItem $scheduleItem): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        if ($user->hasRole('hod') && $user->department_id !== null) {
            $scheduleItem->loadMissing('user');

            return (int) $scheduleItem->user?->department_id === (int) $user->department_id;
        }

        return (int) $scheduleItem->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ScheduleItem $scheduleItem): bool
    {
        return (int) $scheduleItem->user_id === (int) $user->id || $user->hasRole('admin');
    }

    public function delete(User $user, ScheduleItem $scheduleItem): bool
    {
        return $this->update($user, $scheduleItem);
    }

    public function generateWeek(User $user): bool
    {
        return true;
    }
}