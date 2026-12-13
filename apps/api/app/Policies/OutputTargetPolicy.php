<?php

namespace App\Policies;

use App\Models\OutputTarget;
use App\Models\User;

class OutputTargetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, OutputTarget $outputTarget): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod']);
    }

    public function update(User $user, OutputTarget $outputTarget): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, OutputTarget $outputTarget): bool
    {
        return $this->create($user);
    }
}