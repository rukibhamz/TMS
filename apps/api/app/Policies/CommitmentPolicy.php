<?php

namespace App\Policies;

use App\Models\Commitment;
use App\Models\User;
use App\Policies\Concerns\ChecksProgrammeDepartment;

class CommitmentPolicy
{
    use ChecksProgrammeDepartment;

    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, Commitment $commitment): bool
    {
        $commitment->loadMissing('programme');

        return $this->userCanReadProgramme($user, $commitment->programme);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'staff']);
    }

    public function update(User $user, Commitment $commitment): bool
    {
        $commitment->loadMissing('programme');

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($this->userCanManageProgrammeDepartment($user, $commitment->programme)) {
            return true;
        }

        return $user->hasRole('staff')
            && (int) $commitment->owner_id === (int) $user->id;
    }

    public function delete(User $user, Commitment $commitment): bool
    {
        $commitment->loadMissing('programme');

        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->userCanManageProgrammeDepartment($user, $commitment->programme);
    }
}