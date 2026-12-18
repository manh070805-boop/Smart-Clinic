<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\AppointmentRescheduledOrCancelledNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentManagementService
{
    /**
     * Lấy danh sách lịch hẹn của bệnh nhân (mới nhất lên đầu).
     */
    public function getPatientAppointments(User $patient): Collection
    {
        return Appointment::with(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule'])
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->orderByDesc('appointment_id')
            ->get();
    }

    /**
     * Lấy danh sách khung giờ khả dụng để đổi lịch (cùng chuyên khoa, trong tương lai, còn chỗ).
     */
    public function getAvailableRescheduleSlots(User $patient, Appointment $appointment, ?string $workDate = null): Collection
    {
        if ((int) $appointment->patient_id !== (int) $patient->id) {
            throw new AuthorizationException('Bạn không có quyền xem lịch đổi cho phiếu hẹn này.');
        }

        $appointment->loadMissing('doctor.specialty');
        $specialtyId = $appointment->doctor?->specialty_id;

        if (! $specialtyId) {
            return collect();
        }

        $doctorIds = Doctor::where('specialty_id', $specialtyId)->pluck('doctor_id');
        $today = Carbon::today()->toDateString();

        $query = Schedule::with(['doctor.user', 'doctor.clinic'])
            ->whereIn('doctor_id', $doctorIds)
            ->where('schedule_id', '!=', $appointment->schedule_id)
            ->where('is_day_off', false)
            ->where('status', Schedule::STATUS_AVAILABLE);

        if ($workDate) {
            $query->whereDate('work_date', $workDate);
        } else {
            $query->whereDate('work_date', '>=', $today)
                ->whereDate('work_date', '<=', Carbon::today()->addDays(7)->toDateString());
        }

        /** @var Collection<int, Schedule> $schedules */
        $schedules = $query->orderBy('work_date')
            ->orderBy('start_time')
            ->get();

        return $schedules
            ->filter(function (Schedule $schedule) {
                $startDateTime = Carbon::parse($schedule->work_date->format('Y-m-d').' '.$schedule->start_time);

                return $startDateTime->isFuture() && $schedule->isBookable();
            })
            ->values()
            ->map(function (Schedule $schedule) {
                return [
                    'schedule_id' => $schedule->schedule_id,
                    'doctor_id' => $schedule->doctor_id,
                    'doctor_name' => $schedule->doctor?->user?->name,
                    'doctor_degree' => $schedule->doctor?->degree,
                    'clinic_name' => $schedule->doctor?->clinic?->clinic_name,
                    'work_date' => $schedule->work_date->format('Y-m-d'),
                    'work_date_label' => $schedule->work_date->format('d/m/Y'),
                    'start_time' => substr((string) $schedule->start_time, 0, 5),
                    'end_time' => substr((string) $schedule->end_time, 0, 5),
                ];
            });
    }

    /**
     * Tổng hợp danh sách (Ngày khám + Bác sĩ cùng chuyên khoa) khả dụng để đổi lịch theo mô hình bốc số STT (Cách A).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getAvailableRescheduleDayOptions(User $patient, Appointment $appointment, ?string $workDate = null): Collection
    {
        $slots = $this->getAvailableRescheduleSlots($patient, $appointment, $workDate);
        if ($slots->isEmpty()) {
            return collect();
        }

        $currentDoctorId = (int) $appointment->doctor_id;
        $currentDate = $appointment->appointment_date?->format('Y-m-d');

        $dates = $slots->pluck('work_date')->unique()->values()->all();
        $doctorIds = $slots->pluck('doctor_id')->unique()->values()->all();

        $maxQueues = Appointment::whereIn('doctor_id', $doctorIds)
            ->whereIn('appointment_date', $dates)
            ->selectRaw('doctor_id, DATE(appointment_date) as work_date, MAX(queue_number) as max_queue')
            ->groupBy('doctor_id', 'work_date')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->doctor_id.'|'.$row->work_date => (int) ($row->max_queue ?? 0)]);

        return $slots
            ->groupBy(fn (array $slot) => $slot['doctor_id'].'|'.$slot['work_date'])
            ->reject(function ($group) use ($currentDoctorId, $currentDate) {
                $first = $group->first();

                return (int) $first['doctor_id'] === $currentDoctorId && $first['work_date'] === $currentDate;
            })
            ->map(function ($group, $key) use ($maxQueues) {
                $first = $group->first();

                return [
                    'doctor_id' => $first['doctor_id'],
                    'doctor_name' => $first['doctor_name'],
                    'doctor_degree' => $first['doctor_degree'],
                    'clinic_name' => $first['clinic_name'],
                    'work_date' => $first['work_date'],
                    'work_date_label' => $first['work_date_label'],
                    'remaining_slots' => $group->count(),
                    'next_queue_number' => ((int) ($maxQueues[$key] ?? 0)) + 1,
                    'first_schedule_id' => $first['schedule_id'],
                ];
            })
            ->values();
    }

    /**
     * Hủy lịch hẹn của bệnh nhân (chỉ cần phiếu đang ở trạng thái Pending).
     */
    public function cancel(User $patient, Appointment $appointment, string $cancelReason): Appointment
    {
        $updated = DB::transaction(function () use ($patient, $appointment, $cancelReason) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['schedule'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedAppointment->patient_id !== (int) $patient->id) {
                throw new AuthorizationException('Bạn không có quyền hủy lịch hẹn của người khác (LH10).');
            }

            if ($lockedAppointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể hủy lịch hẹn đang ở trạng thái Chờ khám (LH09).',
                ]);
            }

            $lockedAppointment->update([
                'status' => Appointment::STATUS_CANCELLED,
                'cancel_reason' => trim($cancelReason),
            ]);

            Schedule::releaseSlotIfAvailable($lockedAppointment->schedule_id);

            AuditLogService::record(
                action: 'appointment.cancelled',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: ['status' => Appointment::STATUS_PENDING],
                newValues: ['status' => Appointment::STATUS_CANCELLED, 'cancel_reason' => trim($cancelReason)],
                note: "Bệnh nhân hủy lịch hẹn {$lockedAppointment->appointment_code}.",
                actor: $patient
            );

            return $lockedAppointment->fresh(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);
        });

        NotificationDispatcher::send(
            $patient,
            new AppointmentRescheduledOrCancelledNotification($updated, 'cancelled', trim($cancelReason))
        );

        return $updated;
    }

    /**
     * Đổi lịch hẹn theo Bác sĩ + Ngày khám cùng chuyên khoa (Cách A — tự chọn suất trống & cấp lại STT mới).
     */
    public function rescheduleByDoctorAndDate(User $patient, Appointment $appointment, int $newDoctorId, string $newWorkDate): Appointment
    {
        $candidate = Schedule::where('doctor_id', $newDoctorId)
            ->whereDate('work_date', $newWorkDate)
            ->where('is_day_off', false)
            ->where('status', Schedule::STATUS_AVAILABLE)
            ->orderBy('start_time')
            ->get()
            ->first(function (Schedule $schedule) {
                $startDateTime = Carbon::parse($schedule->work_date->format('Y-m-d').' '.$schedule->start_time);

                return $startDateTime->isFuture() && $schedule->isBookable();
            });

        if (! $candidate) {
            throw ValidationException::withMessages([
                'new_work_date' => 'Bác sĩ không còn lượt tiếp nhận trống trong ngày đã chọn. Lịch hẹn cũ của bạn vẫn được giữ nguyên (LH13).',
            ]);
        }

        return $this->reschedule($patient, $appointment, (int) $candidate->schedule_id);
    }

    /**
     * Đổi lịch hẹn sang lịch mới cùng chuyên khoa trong 1 DB::transaction() (LH12–LH14).
     */
    public function reschedule(User $patient, Appointment $appointment, int $newScheduleId): Appointment
    {
        $updated = DB::transaction(function () use ($patient, $appointment, $newScheduleId) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['doctor', 'schedule'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedAppointment->patient_id !== (int) $patient->id) {
                throw new AuthorizationException('Bạn không có quyền đổi lịch hẹn của người khác (LH10).');
            }

            if ($lockedAppointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể đổi lịch hẹn đang ở trạng thái Chờ khám.',
                ]);
            }

            if ((int) $lockedAppointment->schedule_id === $newScheduleId) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Vui lòng chọn khung giờ mới khác với lịch hẹn hiện tại.',
                ]);
            }

            $oldScheduleId = $lockedAppointment->schedule_id;

            // Khóa cả khung giờ cũ & mới theo thứ tự ID tăng dần để chống deadlock khi 2 bệnh nhân đổi chéo ca
            $lockIds = array_values(array_unique(array_filter([$oldScheduleId, $newScheduleId])));
            sort($lockIds);
            $lockedSchedules = Schedule::with('doctor')
                ->whereIn('schedule_id', $lockIds)
                ->orderBy('schedule_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('schedule_id');

            /** @var Schedule|null $newSchedule */
            $newSchedule = $lockedSchedules->get($newScheduleId);
            if (! $newSchedule) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Khung giờ khám mới không tồn tại.',
                ]);
            }

            // Kiểm tra cùng chuyên khoa
            if ((int) $newSchedule->doctor?->specialty_id !== (int) $lockedAppointment->doctor?->specialty_id) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Chỉ được phép đổi sang khung giờ mới thuộc cùng chuyên khoa.',
                ]);
            }

            // Kiểm tra ngày nghỉ / ca hủy (LH04)
            if ($newSchedule->is_day_off || $newSchedule->status === Schedule::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Khung giờ mới thuộc ngày nghỉ hoặc ca khám đã ngừng hoạt động.',
                ]);
            }

            // Kiểm tra khung giờ mới phải ở tương lai (LH03)
            $newStartDateTime = Carbon::parse($newSchedule->work_date->format('Y-m-d').' '.$newSchedule->start_time);
            if (! $newStartDateTime->isFuture()) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Không thể đổi sang khung giờ đã bắt đầu hoặc trong quá khứ.',
                ]);
            }

            // Kiểm tra sức chứa khung giờ mới (LH13)
            $activeNewCount = Appointment::where('schedule_id', $newSchedule->schedule_id)
                ->active()
                ->lockForUpdate()
                ->count();

            if ($newSchedule->status === Schedule::STATUS_FULL || $activeNewCount >= $newSchedule->max_patients) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Khung giờ mới vừa hết chỗ. Lịch hẹn cũ của bạn vẫn được giữ nguyên (LH13).',
                ]);
            }

            // Kiểm tra bệnh nhân không bị trùng giờ với lịch hẹn khác (LH15)
            $hasOverlap = Appointment::where('patient_id', $patient->id)
                ->where('appointment_id', '!=', $lockedAppointment->appointment_id)
                ->whereDate('appointment_date', $newSchedule->work_date->format('Y-m-d'))
                ->where('start_time', $newSchedule->start_time)
                ->active()
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Bạn đã có lịch hẹn khác vào khung giờ mới này (LH15).',
                ]);
            }

            $newDateString = $newSchedule->work_date->format('Y-m-d');
            $oldDateString = $lockedAppointment->appointment_date?->format('Y-m-d');
            $doctorOrDateChanged = (int) $lockedAppointment->doctor_id !== (int) $newSchedule->doctor_id
                || $oldDateString !== $newDateString;

            $newQueueNumber = ($doctorOrDateChanged || $lockedAppointment->queue_number === null)
                ? Appointment::nextQueueNumberForDoctorDate((int) $newSchedule->doctor_id, $newDateString)
                : $lockedAppointment->queue_number;

            $oldSnapshot = [
                'doctor_id' => $lockedAppointment->doctor_id,
                'schedule_id' => $oldScheduleId,
                'appointment_date' => $oldDateString,
                'start_time' => $lockedAppointment->start_time,
                'queue_number' => $lockedAppointment->queue_number,
            ];

            // Cập nhật lịch hẹn sang lịch mới & cấp lại STT nếu đổi ngày/bác sĩ
            $lockedAppointment->update([
                'doctor_id' => $newSchedule->doctor_id,
                'schedule_id' => $newSchedule->schedule_id,
                'appointment_date' => $newDateString,
                'start_time' => $newSchedule->start_time,
                'queue_number' => $newQueueNumber,
                'is_affected_by_leave' => false,
                'leave_contacted_at' => null,
                'leave_contacted_by' => null,
                'leave_support_note' => null,
                'rescheduled_at' => Carbon::now(),
                'reminder_sent_at' => null,
            ]);

            // Đánh dấu khung giờ mới là Full nếu đã đạt sức chứa
            if (($activeNewCount + 1) >= $newSchedule->max_patients) {
                $newSchedule->update(['status' => Schedule::STATUS_FULL]);
            }

            // Giải phóng chỗ khung giờ cũ sau khi đã giữ chắc khung giờ mới
            Schedule::releaseSlotIfAvailable($oldScheduleId);

            AuditLogService::record(
                action: 'appointment.rescheduled',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: $oldSnapshot,
                newValues: [
                    'doctor_id' => $newSchedule->doctor_id,
                    'schedule_id' => $newSchedule->schedule_id,
                    'appointment_date' => $newSchedule->work_date->format('Y-m-d'),
                    'start_time' => $newSchedule->start_time,
                ],
                note: "Bệnh nhân đổi lịch hẹn {$lockedAppointment->appointment_code}.",
                actor: $patient
            );

            return $lockedAppointment->fresh(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);
        });

        NotificationDispatcher::send(
            $patient,
            new AppointmentRescheduledOrCancelledNotification($updated, 'rescheduled')
        );

        return $updated;
    }
}
