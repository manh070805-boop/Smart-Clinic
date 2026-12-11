<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\DoctorDayOffAffectedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminScheduleService
{
    /**
     * Tạo ca làm việc / khung giờ khám mới cho bác sĩ (UC_A03).
     *
     * @param  array{doctor_id: int, clinic_id: int, work_date: string, start_time: string, end_time: string, max_patients?: int}  $data
     *
     * @throws ValidationException
     */
    public function createSchedule(array $data): Schedule
    {
        $startTime = strlen($data['start_time']) === 5 ? $data['start_time'].':00' : $data['start_time'];
        $endTime = strlen($data['end_time']) === 5 ? $data['end_time'].':00' : $data['end_time'];

        if ($endTime <= $startTime) {
            throw ValidationException::withMessages([
                'end_time' => 'Giờ kết thúc phải lớn hơn giờ bắt đầu.',
            ]);
        }

        // Chặn tạo khung giờ trùng hoặc chồng lấn với ca đang hoạt động của cùng bác sĩ trong ngày
        $hasOverlap = Schedule::where('doctor_id', $data['doctor_id'])
            ->whereDate('work_date', $data['work_date'])
            ->where('status', '!=', Schedule::STATUS_CANCELLED)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'start_time' => 'Bác sĩ đã có khung giờ làm việc trùng hoặc chồng lấn trong ngày này.',
            ]);
        }

        return Schedule::create([
            'doctor_id' => $data['doctor_id'],
            'clinic_id' => $data['clinic_id'],
            'work_date' => $data['work_date'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'max_patients' => $data['max_patients'] ?? 1,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);
    }

    /**
     * Xử lý Bác sĩ nghỉ đột xuất (UC_A04, LH16):
     * - Khóa khung giờ (is_day_off = true, status = cancelled) để không nhận đặt lịch mới.
     * - Tự động gắn cờ is_affected_by_leave = true cho các lịch hẹn đang pending trong ca đó
     *   để chuyển sang danh sách cần hỗ trợ của Lễ tân (tuyệt đối không xóa lịch hẹn).
     *
     * @return array{schedule: Schedule, affected_count: int}
     *
     * @throws ValidationException
     */
    public function markDayOff(Schedule $schedule): array
    {
        $result = DB::transaction(function () use ($schedule) {
            /** @var Schedule $lockedSchedule */
            $lockedSchedule = Schedule::where('schedule_id', $schedule->schedule_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSchedule->is_day_off && $lockedSchedule->status === Schedule::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'schedule' => 'Khung giờ này đã được đánh dấu nghỉ đột xuất trước đó.',
                ]);
            }

            $oldValues = [
                'is_day_off' => (bool) $lockedSchedule->is_day_off,
                'status' => $lockedSchedule->status,
            ];

            $lockedSchedule->update([
                'is_day_off' => true,
                'status' => Schedule::STATUS_CANCELLED,
            ]);

            $affectedIds = Appointment::where('schedule_id', $lockedSchedule->schedule_id)
                ->where('status', Appointment::STATUS_PENDING)
                ->pluck('appointment_id');

            $affectedCount = $affectedIds->isEmpty()
                ? 0
                : Appointment::whereIn('appointment_id', $affectedIds)->update([
                    'is_affected_by_leave' => true,
                ]);

            AuditLogService::record(
                action: 'schedule.day_off',
                targetType: 'Schedule',
                targetId: $lockedSchedule->schedule_id,
                oldValues: $oldValues,
                newValues: [
                    'is_day_off' => true,
                    'status' => Schedule::STATUS_CANCELLED,
                    'affected_pending_appointments' => $affectedCount,
                ],
                note: "Đánh dấu nghỉ đột xuất ca #{$lockedSchedule->schedule_id} (ảnh hưởng {$affectedCount} lịch Pending)."
            );

            return [
                'schedule' => $lockedSchedule->fresh(['doctor.user', 'doctor.specialty', 'clinic']),
                'affected_count' => $affectedCount,
                'affected_ids' => $affectedIds->all(),
            ];
        });

        if (! empty($result['affected_ids'])) {
            $affectedAppointments = Appointment::with(['patient', 'doctor.user'])
                ->whereIn('appointment_id', $result['affected_ids'])
                ->get();

            $receptionists = User::whereHas('role', fn ($q) => $q->where('role_name', Role::ROLE_RECEPTIONIST))
                ->where('is_active', true)
                ->get();

            foreach ($affectedAppointments as $affectedAppointment) {
                NotificationDispatcher::send(
                    $affectedAppointment->patient,
                    new DoctorDayOffAffectedNotification($affectedAppointment, false)
                );

                foreach ($receptionists as $receptionist) {
                    NotificationDispatcher::send(
                        $receptionist,
                        new DoctorDayOffAffectedNotification($affectedAppointment, true)
                    );
                }
            }
        }

        return [
            'schedule' => $result['schedule'],
            'affected_count' => $result['affected_count'],
        ];
    }
}
