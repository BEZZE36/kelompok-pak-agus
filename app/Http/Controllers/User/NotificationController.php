<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display all notifications - API-first
     */
    public function index()
    {
        $notifications = Notification::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $notifications->getCollection()->each(function ($notification) {
            $notification->append(['icon_emoji', 'color_class', 'time_ago']);
        });

        return response()->json(compact('notifications'));
    }

    /**
     * Get recent notifications for dropdown - API-first
     */
    public function getRecent()
    {
        $userNotifications = Notification::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => 'notification',
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'icon' => $notification->icon_emoji,
                    'color_class' => $notification->color_class,
                    'link' => $notification->link,
                    'is_read' => $notification->is_read,
                    'time_ago' => $notification->time_ago,
                    'timestamp' => $notification->created_at->timestamp,
                ];
            });

        $announcements = \App\Models\Announcement::active()
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($item) {
                $icon = match ($item->notification_type) {
                    'success' => '✅',
                    'warning' => '⚠️',
                    'danger' => '🛑',
                    'info' => 'ℹ️',
                    default => '📢'
                };

                $colorClass = match ($item->notification_type) {
                    'success' => 'bg-green-100 text-green-600 border-green-200',
                    'warning' => 'bg-yellow-100 text-yellow-600 border-yellow-200',
                    'danger' => 'bg-red-100 text-red-600 border-red-200',
                    'info' => 'bg-blue-100 text-blue-600 border-blue-200',
                    default => 'bg-primary-50 text-primary-600 border-primary-200'
                };

                return [
                    'id' => 'ann_' . $item->id,
                    'type' => 'announcement',
                    'title' => $item->title,
                    'message' => $item->message,
                    'icon' => $icon,
                    'color_class' => $colorClass,
                    'link' => $item->link_url ?? '#',
                    'is_read' => false,
                    'time_ago' => $item->created_at->diffForHumans(),
                    'timestamp' => $item->created_at->timestamp,
                ];
            });

        $merged = $userNotifications->concat($announcements)
            ->sortByDesc('timestamp')
            ->values()
            ->take(10);

        $unreadCount = Notification::getUnreadCountForUser(auth()->id());

        return response()->json([
            'notifications' => $merged,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Get unread notification count - API-first
     */
    public function getUnreadCount()
    {
        $count = Notification::getUnreadCountForUser(auth()->id());

        return response()->json(['count' => $count]);
    }

    /**
     * Mark a notification as read - API-first
     */
    public function markAsRead($id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'link' => $notification->link
        ]);
    }

    /**
     * Mark all notifications as read - API-first
     */
    public function markAllAsRead()
    {
        $count = Notification::markAllAsReadForUser(auth()->id());

        return response()->json([
            'success' => true,
            'marked_count' => $count,
        ]);
    }

    /**
     * Delete a notification - API-first
     */
    public function destroy($id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dihapus.'
        ]);
    }

    /**
     * Clear all notifications - API-first
     */
    public function clearAll()
    {
        Notification::where('user_id', auth()->id())->delete();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi berhasil dihapus.'
        ]);
    }
}
