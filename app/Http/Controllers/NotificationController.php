<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Danh sách thông báo In-app của chính người dùng đang đăng nhập.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        if ($request->expectsJson()) {
            $items = $user->notifications()
                ->latest()
                ->limit(15)
                ->get()
                ->map(fn (DatabaseNotification $n) => [
                    'id' => $n->id,
                    'title' => $n->data['title'] ?? 'Thông báo',
                    'message' => $n->data['message'] ?? '',
                    'level' => $n->data['level'] ?? 'info',
                    'url' => $n->data['url'] ?? null,
                    'read_at' => $n->read_at?->toIso8601String(),
                    'created_at_human' => $n->created_at?->diffForHumans(),
                ]);

            return response()->json([
                'success' => true,
                'unread_count' => $user->unreadNotifications()->count(),
                'data' => $items,
            ]);
        }

        $notifications = $user->notifications()->latest()->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Đánh dấu 1 thông báo thuộc về người dùng là đã đọc (chặn 404 nếu thuộc người khác).
     */
    public function markAsRead(Request $request, string $notificationId): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        /** @var DatabaseNotification $notification */
        $notification = $user->notifications()
            ->where('id', $notificationId)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $targetUrl = is_string($notification->data['url'] ?? null)
            ? $notification->data['url']
            : route('notifications.index');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $user->unreadNotifications()->count(),
                'redirect_url' => $targetUrl,
            ]);
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Đánh dấu toàn bộ thông báo chưa đọc của người dùng là đã đọc.
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
