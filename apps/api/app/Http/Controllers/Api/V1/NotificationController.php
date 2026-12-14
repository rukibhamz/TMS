<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InAppNotificationResource;
use App\Models\InAppNotification;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', InAppNotification::class);

        $query = InAppNotification::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id');

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        $unread = (clone $query)->whereNull('read_at')->count();

        return InAppNotificationResource::collection($query->paginate(50))->additional(['unread_count' => $unread]);
    }

    public function read(Request $request, InAppNotification $notification): InAppNotificationResource
    {
        $this->authorize('update', $notification);

        $notification = $this->notificationService->markRead($notification, $request->user());

        return new InAppNotificationResource($notification);
    }

    public function readAll(Request $request): Response
    {
        $this->authorize('viewAny', InAppNotification::class);

        $this->notificationService->markAllRead($request->user());

        return response()->noContent();
    }
}
