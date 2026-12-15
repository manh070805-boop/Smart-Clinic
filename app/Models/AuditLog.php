<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    /** @var array<string, string> */
    public const ACTION_LABELS = [
        'appointment.booked' => 'Đặt lịch khám',
        'appointment.walk_in_booked' => 'Đặt lịch vãng lai tại quầy (Walk-in)',
        'appointment.cancelled' => 'Hủy lịch hẹn',
        'appointment.rescheduled' => 'Đổi lịch hẹn',
        'appointment.checked_in' => 'Tiếp nhận (Check-in)',
        'appointment.no_show' => 'Đánh dấu vắng mặt',
        'appointment.leave_contacted' => 'Liên hệ hỗ trợ nghỉ đột xuất',
        'appointment.exam_started' => 'Bắt đầu khám',
        'appointment.exam_completed' => 'Hoàn tất khám',
        'appointment.transferred_specialty' => 'Chuyển chuyên khoa',
        'schedule.day_off' => 'Đánh dấu nghỉ đột xuất',
        'user.created' => 'Tạo tài khoản',
        'user.role_updated' => 'Cập nhật phân quyền',
        'user.status_toggled' => 'Khóa / Mở khóa tài khoản',
        'user.password_reset' => 'Đặt lại mật khẩu',
        'clinic.created' => 'Thêm phòng khám',
        'clinic.updated' => 'Cập nhật phòng khám',
        'clinic.deleted' => 'Xóa phòng khám',
    ];

    protected $fillable = [
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'old_values',
        'new_values',
        'note',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'id');
    }

    /** @var array<string, string> */
    public const FIELD_LABELS = [
        'name' => 'Họ tên',
        'email' => 'Email',
        'role' => 'Vai trò',
        'is_active' => 'Trạng thái TK',
        'status' => 'Trạng thái',
        'appointment_code' => 'Mã phiếu',
        'doctor_id' => 'Mã BS',
        'schedule_id' => 'Mã ca',
        'appointment_date' => 'Ngày khám',
        'start_time' => 'Giờ bắt đầu',
        'queue_number' => 'STT',
        'cancel_reason' => 'Lý do hủy',
        'examination_note' => 'Kết quả khám',
        'leave_support_note' => 'Ghi chú hỗ trợ',
        'is_day_off' => 'Nghỉ đột xuất',
        'affected_pending_appointments' => 'Lịch bị ảnh hưởng',
        'clinic_name' => 'Phòng khám',
        'address' => 'Địa chỉ',
        'phone' => 'SĐT',
    ];

    /** @var array<string, string> */
    private const VALUE_LABELS = [
        'pending' => 'Chờ khám',
        'checked_in' => 'Đã tiếp nhận',
        'in_progress' => 'Đang khám',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'available' => 'Còn trống',
        'full' => 'Hết chỗ',
    ];

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    /**
     * Chuyển đổi dữ liệu JSON old_values / new_values thành danh sách cặp nhãn-giá trị tiếng Việt dễ đọc.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<int, array{label: string, value: string}>
     */
    public static function formatValues(?array $values): array
    {
        if (empty($values)) {
            return [];
        }

        $rows = [];
        foreach ($values as $key => $val) {
            $label = self::FIELD_LABELS[$key] ?? (string) $key;

            if (is_bool($val)) {
                $formatted = match ($key) {
                    'is_active' => $val ? 'Hoạt động' : 'Đã khóa',
                    default => $val ? 'Có' : 'Không',
                };
            } elseif ($val === null || $val === '') {
                $formatted = '—';
            } elseif (is_array($val)) {
                $formatted = implode(', ', array_map('strval', $val));
            } else {
                $strVal = (string) $val;
                $formatted = self::VALUE_LABELS[strtolower($strVal)] ?? $strVal;
            }

            $rows[] = ['label' => $label, 'value' => $formatted];
        }

        return $rows;
    }
}
