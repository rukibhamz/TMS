<?php

namespace App\Policies;

use App\Models\ActivityReport;
use App\Models\User;

class ActivityReportPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ActivityReport $activityReport): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        if ($activityReport->user_id === $user->id) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && $user->department_id === $activityReport->user?->department_id;
    }

    public function generate(User $user, ?User $subject = null): bool
    {
        $subject ??= $user;

        if ($user->id === $subject->id) {
            return true;
        }

        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id !== null
            && $user->department_id === $subject->department_id;
    }
}
