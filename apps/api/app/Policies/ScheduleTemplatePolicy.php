<?php

namespace App\Policies;

use App\Models\ScheduleTemplate;
use App\Models\User;

class ScheduleTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ScheduleTemplate $scheduleTemplate): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod']);
    }

    public function update(User $user, ScheduleTemplate $scheduleTemplate): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, ScheduleTemplate $scheduleTemplate): bool
    {
        return $this->create($user);
    }
}