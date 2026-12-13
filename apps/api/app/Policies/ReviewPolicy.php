<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;
use App\Policies\Concerns\ChecksProgrammeDepartment;

class ReviewPolicy
{
    use ChecksProgrammeDepartment;

    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'executive', 'hr'])) {
            return true;
        }

        return $user->department_id !== null;
    }

    public function view(User $user, Review $review): bool
    {
        $review->loadMissing('programme');

        return $this->userCanReadProgramme($user, $review->programme);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'staff']);
    }

    public function update(User $user, Review $review): bool
    {
        $review->loadMissing('programme');

        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->userCanManageProgrammeDepartment($user, $review->programme);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->update($user, $review);
    }
}