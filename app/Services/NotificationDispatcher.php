<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationDispatcher
{
    /**
     * Gửi thông báo an toàn: ưu tiên ghi kênh database trước và không làm lỗi luồng nghiệp vụ nếu SMTP gặp sự cố.
     */
    public static function send(?User $recipient, Notification $notification): void
    {
        if (! $recipient) {
            return;
        }

        try {
            $recipient->notify($notification);
        } catch (Throwable $e) {
            Log::warning('Không thể hoàn tất gửi thông báo (có thể do cấu hình SMTP/mạng).', [
                'notification' => $notification::class,
                'user_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
