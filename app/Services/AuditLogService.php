<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;

class AuditLogService
{
    /** @var array<int, string> */
    private const SENSITIVE_KEYS = ['password', 'remember_token', 'cccd', 'token', 'secret'];

    /**
     * Ghi nhận 1 sự kiện thay đổi quan trọng vào bảng audit_logs (SC02, SC03).
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        string $action,
        string $targetType,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $note = null,
        ?User $actor = null
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $actor?->id ?? auth()->id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => self::sanitize($oldValues),
            'new_values' => self::sanitize($newValues),
            'note' => $note !== null ? mb_substr(trim($note), 0, 500) : null,
            'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Loại bỏ các trường nhạy cảm (PII/secret) trước khi lưu nhật ký.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>|null
     */
    private static function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $clean = [];
        foreach ($payload as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }
}
