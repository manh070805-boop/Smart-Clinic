<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use HasFactory;

    protected $table = 'appointments';

    protected $primaryKey = 'appointment_id';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CHECKED_IN = 'checked_in';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var array<int, string> */
    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CHECKED_IN,
        self::STATUS_IN_PROGRESS,
    ];

    protected $fillable = [
        'appointment_code',
        'patient_id',
        'doctor_id',
        'schedule_id',
        'appointment_date',
        'start_time',
        'queue_number',
        'status',
        'exam_started_at',
        'symptom_description',
        'ai_extracted_data',
        'cancel_reason',
        'examination_note',
        'transferred_from_doctor_id',
        'transferred_at',
        'transfer_reason',
        'is_affected_by_leave',
        'leave_contacted_at',
        'leave_contacted_by',
        'leave_support_note',
        'rescheduled_at',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'exam_started_at' => 'datetime',
            'transferred_at' => 'datetime',
            'is_affected_by_leave' => 'boolean',
            'leave_contacted_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'queue_number' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        $term = trim($search);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('appointment_code', 'like', "%{$term}%")
                ->orWhereHas('patient', function (Builder $patientQuery) use ($term) {
                    $patientQuery->where('name', 'like', "%{$term}%")
                        ->orWhere('cccd', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id', 'id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id', 'doctor_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id', 'schedule_id');
    }

    public function leaveContactedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leave_contacted_by', 'id');
    }

    public function transferredFromDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'transferred_from_doctor_id', 'doctor_id');
    }

    /**
     * Cấp số thứ tự khám kế tiếp (#1, #2, #3...) theo Bác sĩ và Ngày khám (dùng chung cho đặt online, vãng lai, check-in, chuyển khoa).
     * Gọi bên trong DB::transaction() để khóa chống cấp trùng STT khi nhiều yêu cầu đồng thời.
     */
    public static function nextQueueNumberForDoctorDate(int $doctorId, string $dateString): int
    {
        $maxQueue = self::whereDate('appointment_date', $dateString)
            ->where('doctor_id', $doctorId)
            ->lockForUpdate()
            ->max('queue_number');

        return ((int) $maxQueue) + 1;
    }

    /**
     * Lấy mốc thời gian bắt đầu khám thực tế (fallback về updated_at cho các ca cũ đã vào trạng thái đang khám).
     */
    public function effectiveExamStartedAt(): ?Carbon
    {
        if ($this->exam_started_at instanceof Carbon) {
            return $this->exam_started_at;
        }

        if ($this->status === self::STATUS_IN_PROGRESS && $this->updated_at instanceof Carbon) {
            return $this->updated_at;
        }

        return null;
    }

    /**
     * Số giây đã trôi qua kể từ lúc bắt đầu khám.
     */
    public function examElapsedSeconds(?int $nowTimestampMs = null): int
    {
        $startedAt = $this->effectiveExamStartedAt();
        if (! $startedAt) {
            return 0;
        }

        $nowMs = $nowTimestampMs ?? Carbon::now()->getTimestampMs();

        return max(0, (int) floor(($nowMs - $startedAt->getTimestampMs()) / 1000));
    }

    /**
     * Định dạng thời lượng đang khám (MM:SS hoặc HH:MM:SS).
     */
    public function formattedExamElapsed(?int $nowTimestampMs = null): string
    {
        $totalSeconds = $this->examElapsedSeconds($nowTimestampMs);
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    /**
     * Thời điểm bắt đầu khám (Carbon datetime)
     */
    public function getStartDateTimeAttribute(): Carbon
    {
        return Carbon::parse($this->appointment_date->format('Y-m-d').' '.$this->start_time);
    }

    /**
     * Kiểm tra điều kiện Hủy hoặc Đổi lịch (SC03, LH07, LH08, LH16):
     * - Trạng thái phải là Pending (chưa check-in, chưa khám, chưa hủy).
     * - Ngoại lệ LH16: nếu lịch bị ảnh hưởng do bác sĩ nghỉ đột xuất -> miễn mốc 2 giờ để bệnh nhân chủ động đổi/hủy ngay.
     * - Lịch bình thường: thời điểm hiện tại phải cách giờ khám ít nhất 2 giờ (>= 120 phút).
     */
    public function canBeCancelledOrRescheduled(): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        if ($this->is_affected_by_leave) {
            return true;
        }

        $now = Carbon::now();
        $startDateTime = $this->start_date_time;

        // Cho phép nếu còn ít nhất 2 giờ (120 phút)
        return $now->diffInMinutes($startDateTime, false) >= 120;
    }

    /**
     * Kiểm tra điều kiện đánh dấu Vắng mặt (No-Show theo SC04):
     * - Trạng thái là Pending.
     * - Thời điểm hiện tại đã quá giờ bắt đầu từ 15 phút trở lên.
     */
    public function isNoShowEligible(): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $now = Carbon::now();
        $startDateTime = $this->start_date_time;

        return $now->diffInMinutes($startDateTime, false) <= -15;
    }
}
