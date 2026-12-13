<?php

namespace App\Policies;

use App\Models\Risk;
use App\Models\User;
use App\Policies\Concerns\ChecksProgrammeDepartment;

class RiskPolicy
{
    use ChecksProgrammeDepartment;

    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, Risk $risk): bool
    {
        $risk->loadMissing('programme');

        return $this->userCanReadProgramme($user, $risk->programme);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'staff']);
    }

    public function update(User $user, Risk $risk): bool
    {
        $risk->loadMissing('programme');

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($this->userCanManageProgrammeDepartment($user, $risk->programme)) {
            return true;
        }

        return $user->hasRole('staff')
            && (int) $risk->owner_id === (int) $user->id;
    }

    public function delete(User $user, Risk $risk): bool
    {
        $risk->loadMissing('programme');

        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->userCanManageProgrammeDepartment($user, $risk->programme);
    }
}