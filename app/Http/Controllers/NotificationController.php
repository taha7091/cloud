<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $notifications = Notification::query()
            ->forUser($user->id)
            ->latestFirst()
            ->limit(15)
            ->get()
            ->map(fn (Notification $notification) => [
                'id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'action_url' => $notification->action_url,
                'is_read' => $notification->is_read,
                'created_at' => optional($notification->created_at)->toIso8601String(),
                'created_at_human' => optional($notification->created_at)?->diffForHumans(),
                'type' => $notification->type,
                'data' => $notification->data,
            ]);

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::query()
                ->forUser($user->id)
                ->unread()
                ->count(),
        ]);
    }

    public function unreadCount()
    {
        return response()->json([
            'unread_count' => Notification::query()
                ->forUser(Auth::id())
                ->unread()
                ->count(),
        ]);
    }

    public function show(Notification $notification)
    {
        abort_unless($notification->user_id === Auth::id(), 403);

        return response()->json($notification);
    }

    public function markAsRead(Notification $notification)
    {
        abort_unless($notification->user_id === Auth::id(), 403);

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'notification' => $notification->fresh(),
            'unread_count' => Notification::query()
                ->forUser(Auth::id())
                ->unread()
                ->count(),
        ]);
    }

    public function markAllAsRead()
    {
        Notification::query()
            ->forUser(Auth::id())
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }
}
