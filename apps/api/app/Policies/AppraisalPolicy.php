<?php

namespace App\Policies;

use App\Models\Appraisal;
use App\Models\User;

class AppraisalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Appraisal $appraisal): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        if ((int) $appraisal->user_id === (int) $user->id) {
            return true;
        }

        if ($user->hasRole('hod')) {
            return (int) $appraisal->appraiser_id === (int) $user->id
                || $this->sameDepartment($user, $appraisal);
        }

        return false;
    }

    public function updateScores(User $user, Appraisal $appraisal): bool
    {
        $appraisal->loadMissing('cycle.period');
        if ($appraisal->cycle?->period?->isClosed()) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'hr'])) {
            return true;
        }

        return $user->hasRole('hod') && (int) $appraisal->appraiser_id === (int) $user->id;
    }

    public function submit(User $user, Appraisal $appraisal): bool
    {
        return $this->updateScores($user, $appraisal);
    }

    public function acknowledge(User $user, Appraisal $appraisal): bool
    {
        return (int) $appraisal->user_id === (int) $user->id;
    }

    public function dispute(User $user, Appraisal $appraisal): bool
    {
        return $this->acknowledge($user, $appraisal);
    }

    public function finalize(User $user, Appraisal $appraisal): bool
    {
        $appraisal->loadMissing('cycle.period');
        if ($appraisal->cycle?->period?->isClosed()) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'hr']);
    }

    private function sameDepartment(User $user, Appraisal $appraisal): bool
    {
        if ($user->department_id === null) {
            return false;
        }

        $appraisal->loadMissing('user');

        return (int) $appraisal->user?->department_id === (int) $user->department_id;
    }
}