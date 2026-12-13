<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\KpiSnapshot;
use App\Models\User;

class KpiSnapshotPolicy
{
    public function viewUser(User $user, User $subject): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        if ((int) $user->id === (int) $subject->id) {
            return true;
        }

        if ($user->hasRole('hod') && $user->department_id !== null) {
            return (int) $subject->department_id === (int) $user->department_id;
        }

        return false;
    }

    public function viewDepartment(User $user, Department $department): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive', 'hod'])) {
            if ($user->hasRole('hod') && ! $user->hasAnyRole(['admin', 'hr', 'executive'])) {
                return (int) $department->id === (int) $user->department_id;
            }

            return true;
        }

        return false;
    }

    public function viewOrganization(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr', 'executive', 'hod']);
    }

    public function runSnapshots(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr']);
    }

    public function view(User $user, KpiSnapshot $snapshot): bool
    {
        return match ($snapshot->entity_type) {
            KpiSnapshot::ENTITY_USER => $this->viewUser($user, User::query()->findOrFail($snapshot->entity_id)),
            KpiSnapshot::ENTITY_DEPARTMENT => $this->viewDepartment($user, Department::query()->findOrFail($snapshot->entity_id)),
            KpiSnapshot::ENTITY_ORGANIZATION => $this->viewOrganization($user),
            default => false,
        };
    }
}