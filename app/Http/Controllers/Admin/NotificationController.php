<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index()
    {
        $admin = auth('admin')->user();
        $notifications = $admin->notifications()->paginate(20);

        // Transform for Vue
        $notifications->getCollection()->transform(fn($notification) => [
        'id' => $notification->id,
        'data' => $notification->data,
        'read_at' => $notification->read_at,
        'created_at' => $notification->created_at,
        ]);

        return response()->json([
            'notifications' => $notifications
        ]);
    }

    // API: Get notifications for dropdown
    public function apiIndex()
    {
        $admin = auth('admin')->user();

        // SECURITY: Return 401 if not authenticated - don't expose admin routes
        if (!$admin) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Authentication required'
            ], 401);
        }

        $notifications = $admin->notifications()
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($notification) {
            return [
            'id' => $notification->id,
            'title' => $notification->data['title'] ?? 'Notifikasi',
            'message' => $notification->data['message'] ?? '',
            'icon' => $notification->data['icon'] ?? '📌',
            'color' => $notification->data['color'] ?? 'bg-blue-100 text-blue-600',
            'url' => $notification->data['url'] ?? '#',
            'time' => $notification->created_at->diffForHumans(),
            'read_at' => $notification->read_at,
            ];
        });

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $admin->unreadNotifications()->count(),
        ]);
    }

    // API: Mark all as read
    public function markAllRead()
    {
        $admin = auth('admin')->user();
        $admin->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.'
        ]);
    }

    // Mark single notification as read
    public function markAsRead($id)
    {
        $admin = auth('admin')->user();
        $notification = $admin->notifications()->find($id);

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.'
        ]);
    }

    // Delete notification
    public function destroy($id)
    {
        $admin = auth('admin')->user();
        $notification = $admin->notifications()->find($id);

        if ($notification) {
            $notification->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi dihapus.'
        ]);
    }

    // Clear all notifications
    public function clearAll()
    {
        $admin = auth('admin')->user();
        $admin->notifications()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi dihapus.'
        ]);
    }
}
