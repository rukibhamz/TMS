<?php

namespace App\Policies;

use App\Models\Evidence;
use App\Models\FinanceRequest;
use App\Models\Goal;
use App\Models\ScheduleItem;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class EvidencePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Evidence $evidence): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ((int) $evidence->uploaded_by === (int) $user->id) {
            return true;
        }

        $evidence->loadMissing('attachable');

        return $evidence->attachable !== null && $this->canAccessAttachable($user, $evidence->attachable);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'staff']);
    }

    public function upload(User $user, Model $attachable): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $this->userOwnsAttachable($user, $attachable);
    }

    public function verify(User $user, Evidence $evidence): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $user->hasRole('hod')) {
            return false;
        }

        $evidence->loadMissing('attachable');

        return $evidence->attachable !== null
            && $this->hodCanManageAttachable($user, $evidence->attachable);
    }

    public function returnEvidence(User $user, Evidence $evidence): bool
    {
        return $this->verify($user, $evidence);
    }

    public function download(User $user, Evidence $evidence): bool
    {
        return $this->view($user, $evidence);
    }

    private function canAccessAttachable(User $user, Model $attachable): bool
    {
        if ($user->hasAnyRole(['executive', 'hr'])) {
            return true;
        }

        if ($attachable instanceof FinanceRequest && $user->hasRole('finance')) {
            return true;
        }

        if ($this->userOwnsAttachable($user, $attachable)) {
            return true;
        }

        if ($user->hasRole('hod')) {
            return $this->hodCanManageAttachable($user, $attachable);
        }

        return false;
    }

    private function userOwnsAttachable(User $user, Model $attachable): bool
    {
        if ($attachable instanceof Task) {
            return (int) $attachable->assignee_id === (int) $user->id;
        }

        if ($attachable instanceof Goal) {
            return (int) $attachable->owner_user_id === (int) $user->id;
        }

        if ($attachable instanceof ScheduleItem) {
            return (int) $attachable->user_id === (int) $user->id;
        }

        if ($attachable instanceof FinanceRequest) {
            return (int) $attachable->requester_id === (int) $user->id;
        }

        return false;
    }

    private function hodCanManageAttachable(User $user, Model $attachable): bool
    {
        if ($user->department_id === null) {
            return false;
        }

        if ($attachable instanceof Task) {
            $attachable->loadMissing(['assignee', 'programme']);

            if ((int) $attachable->assignee?->department_id === (int) $user->department_id) {
                return true;
            }

            return $attachable->programme_id !== null
                && (int) $attachable->programme?->department_id === (int) $user->department_id;
        }

        if ($attachable instanceof Goal) {
            return $attachable->department_id !== null
                && (int) $attachable->department_id === (int) $user->department_id;
        }

        if ($attachable instanceof ScheduleItem) {
            $attachable->loadMissing('user');

            return (int) $attachable->user?->department_id === (int) $user->department_id;
        }

        if ($attachable instanceof FinanceRequest) {
            return (int) $attachable->department_id === (int) $user->department_id;
        }

        return false;
    }
}