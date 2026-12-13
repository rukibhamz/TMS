<?php

namespace App\Policies;

use App\Models\SavedChart;
use App\Models\User;

class SavedChartPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->roles()->exists();
    }

    public function view(User $user, SavedChart $savedChart): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        return (int) $savedChart->owner_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->roles()->exists();
    }

    public function update(User $user, SavedChart $savedChart): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        return (int) $savedChart->owner_id === (int) $user->id;
    }

    public function delete(User $user, SavedChart $savedChart): bool
    {
        return $this->update($user, $savedChart);
    }
}