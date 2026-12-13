<?php

namespace App\Services\Notifications;

use App\Models\InAppNotification;
use App\Models\User;
use Illuminate\Support\Carbon;

class NotificationService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function notify(User $user, string $type, array $payload): InAppNotification
    {
        return InAppNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'payload' => $payload,
        ]);
    }

    public function markRead(InAppNotification $notification, User $user): InAppNotification
    {
        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        $notification->read_at = Carbon::now();
        $notification->save();

        return $notification;
    }

    public function markAllRead(User $user): int
    {
        return InAppNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now()]);
    }
}