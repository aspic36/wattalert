<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AlertNotificationResource;
use App\Models\AlertNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $notifications = $request->user()
            ->alertNotifications()
            ->latest('created_at')
            ->limit(100)
            ->get();

        return AlertNotificationResource::collection($notifications);
    }

    public function markAsRead(Request $request, AlertNotification $notification): AlertNotificationResource
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return new AlertNotificationResource($notification);
    }
}
