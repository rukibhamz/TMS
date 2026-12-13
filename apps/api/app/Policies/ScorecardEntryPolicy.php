<?php

namespace App\Policies;

use App\Models\Period;
use App\Models\ScorecardEntry;
use App\Models\User;

class ScorecardEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ScorecardEntry $entry): bool
    {
        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return true;
        }

        if ((int) $entry->user_id === (int) $user->id) {
            return true;
        }

        if ($user->hasRole('hod') && $user->department_id !== null) {
            $entry->loadMissing('user');

            return (int) $entry->user?->department_id === (int) $user->department_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr', 'hod', 'staff']);
    }

    public function update(User $user, ScorecardEntry $entry): bool
    {
        return $this->canWrite($user, $entry);
    }

    public function createForUser(User $actor, User $subject): bool
    {
        if ($actor->hasAnyRole(['admin', 'hr'])) {
            return true;
        }

        if ((int) $actor->id === (int) $subject->id && $actor->hasRole('staff')) {
            return true;
        }

        if ($actor->hasRole('hod') && $actor->department_id !== null) {
            return (int) $subject->department_id === (int) $actor->department_id;
        }

        return false;
    }

    private function canWrite(User $user, ScorecardEntry $entry): bool
    {
        $entry->loadMissing('user');

        return $this->createForUser($user, $entry->user ?? new User(['id' => $entry->user_id]))
            && $this->weekIsInOpenPeriod($entry->week_ending);
    }

    private function weekIsInOpenPeriod(mixed $weekEnding): bool
    {
        $date = $weekEnding instanceof \Illuminate\Support\Carbon
            ? $weekEnding->toDateString()
            : (string) $weekEnding;

        return Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->exists();
    }
}