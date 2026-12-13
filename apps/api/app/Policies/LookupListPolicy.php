<?php

namespace App\Policies;

use App\Models\LookupList;
use App\Models\User;

class LookupListPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, LookupList $lookupList): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id === $lookupList->department_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasRole('hod');
    }

    public function update(User $user, LookupList $lookupList): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('hod')
            && $user->department_id === $lookupList->department_id;
    }
}