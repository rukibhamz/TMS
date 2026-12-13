<?php

namespace App\Policies;

use App\Models\ScorecardDefinition;
use App\Models\User;

class ScorecardDefinitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr', 'hod', 'executive']);
    }

    public function view(User $user, ScorecardDefinition $definition): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr', 'hod']);
    }

    public function update(User $user, ScorecardDefinition $definition): bool
    {
        return $this->create($user);
    }
}