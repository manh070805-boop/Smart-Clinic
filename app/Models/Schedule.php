<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property \Illuminate\Support\Carbon $work_date
 */
class Schedule extends Model
{
    use HasFactory;

    protected $table = 'schedules';

    protected $primaryKey = 'schedule_id';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_FULL = 'full';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'doctor_id',
        'clinic_id',
        'work_date',
        'start_time',
        'end_time',
        'max_patients',
        'status',
        'is_day_off',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'is_day_off' => 'boolean',
            'max_patients' => 'integer',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id', 'doctor_id');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id', 'clinic_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'schedule_id', 'schedule_id');
    }

    /**
     * Kiểm tra khung giờ có thể đặt được hay không (LH03, LH04):
     * - Chưa bị ngày nghỉ
     * - Trạng thái available
     * - Thời điểm bắt đầu chưa trôi qua
     */
    public function isBookable(): bool
    {
        if ($this->is_day_off || $this->status !== self::STATUS_AVAILABLE) {
            return false;
        }

        $startDateTime = Carbon::parse($this->work_date->format('Y-m-d').' '.$this->start_time);

        return $startDateTime->isFuture();
    }

    public function getActiveAppointmentsCount(): int
    {
        return $this->appointments()
            ->active()
            ->count();
    }

    /**
     * Giải phóng khung giờ về trạng thái available nếu không phải ngày nghỉ/ca hủy và còn chỗ trống.
     * Gọi bên trong DB::transaction().
     */
    public static function releaseSlotIfAvailable(?int $scheduleId): void
    {
        if (! $scheduleId) {
            return;
        }

        /** @var self|null $schedule */
        $schedule = self::where('schedule_id', $scheduleId)
            ->lockForUpdate()
            ->first();

        if (! $schedule || $schedule->is_day_off || $schedule->status === self::STATUS_CANCELLED) {
            return;
        }

        $activeCount = Appointment::where('schedule_id', $schedule->schedule_id)
            ->active()
            ->count();

        if ($activeCount < $schedule->max_patients && $schedule->status === self::STATUS_FULL) {
            $schedule->update(['status' => self::STATUS_AVAILABLE]);
        }
    }
}
