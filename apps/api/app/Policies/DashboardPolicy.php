<?php

namespace App\Policies;

use App\Models\Dashboard;
use App\Models\User;

class DashboardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->roles()->exists();
    }

    public function view(User $user, Dashboard $dashboard): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        if ($dashboard->type === Dashboard::TYPE_CHART) {
            return (int) $dashboard->owner_user_id === (int) $user->id;
        }

        if ($dashboard->type === Dashboard::TYPE_OPERATIONAL && $dashboard->department_id !== null) {
            if ($user->hasRole('hod')) {
                return (int) $user->department_id === (int) $dashboard->department_id;
            }

            if ($user->hasRole('staff')) {
                return (int) $user->department_id === (int) $dashboard->department_id;
            }
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr', 'executive', 'hod', 'staff']);
    }

    public function update(User $user, Dashboard $dashboard): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        if ($dashboard->type === Dashboard::TYPE_CHART) {
            return (int) $dashboard->owner_user_id === (int) $user->id;
        }

        if ($user->hasRole('hod') && $dashboard->department_id !== null) {
            return (int) $user->department_id === (int) $dashboard->department_id;
        }

        return false;
    }

    public function delete(User $user, Dashboard $dashboard): bool
    {
        return $this->update($user, $dashboard);
    }
}