<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\AppointmentBookedNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentBookingService
{
    /**
     * Lấy danh sách khung giờ làm việc của một bác sĩ theo ngày (dùng cho UI Bước 3).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getSchedulesForDoctorAndDate(int $doctorId, string $workDate): Collection
    {
        /** @var Collection<int, Schedule> $schedules */
        $schedules = Schedule::withCount([
            'appointments as active_appointments_count' => fn ($query) => $query->active(),
        ])
            ->where('doctor_id', $doctorId)
            ->whereDate('work_date', $workDate)
            ->orderBy('start_time')
            ->get();

        return $schedules->map(function (Schedule $schedule) {
            $activeCount = (int) $schedule->active_appointments_count;
            $remaining = max(0, $schedule->max_patients - $activeCount);
            $startDateTime = Carbon::parse($schedule->work_date->format('Y-m-d').' '.$schedule->start_time);
            $isPast = ! $startDateTime->isFuture();

            $reason = null;
            if ($schedule->is_day_off || $schedule->status === Schedule::STATUS_CANCELLED) {
                $reason = 'Bác sĩ nghỉ';
            } elseif ($isPast) {
                $reason = 'Đã qua giờ';
            } elseif ($schedule->status === Schedule::STATUS_FULL || $remaining <= 0) {
                $reason = 'Đã kín chỗ';
            }

            return [
                'schedule_id' => $schedule->schedule_id,
                'work_date' => $schedule->work_date->format('Y-m-d'),
                'start_time' => substr($schedule->start_time, 0, 5),
                'end_time' => substr($schedule->end_time, 0, 5),
                'status' => $schedule->status,
                'is_day_off' => $schedule->is_day_off,
                'is_bookable' => $schedule->isBookable() && $remaining > 0,
                'remaining_slots' => $remaining,
                'unavailable_reason' => $reason,
            ];
        })->values();
    }

    /**
     * Tổng hợp thông tin bốc số theo ngày cho 1 bác sĩ (Cách A — không bắt chọn từng khung giờ 30 phút).
     *
     * @return array<string, mixed>
     */
    public function getQueueSummaryForDoctorAndDate(int $doctorId, string $workDate): array
    {
        $schedules = $this->getSchedulesForDoctorAndDate($doctorId, $workDate);
        $bookableSchedules = $schedules->filter(fn (array $s) => (bool) ($s['is_bookable'] ?? false))->values();
        $firstBookable = $bookableSchedules->first();
        $remainingSlots = (int) $bookableSchedules->sum('remaining_slots');

        $maxQueue = Appointment::whereDate('appointment_date', $workDate)
            ->where('doctor_id', $doctorId)
            ->max('queue_number');

        $unavailableReason = null;
        if ($schedules->isEmpty()) {
            $unavailableReason = 'Bác sĩ chưa mở lịch khám trong ngày này.';
        } elseif (! $firstBookable) {
            $allDayOff = $schedules->every(fn (array $s) => (bool) ($s['is_day_off'] ?? false) || ($s['status'] ?? null) === Schedule::STATUS_CANCELLED);
            $unavailableReason = $allDayOff
                ? 'Bác sĩ nghỉ khám trong ngày này.'
                : 'Ngày này đã hết lượt tiếp nhận hoặc đã qua giờ làm việc.';
        }

        return [
            'doctor_id' => $doctorId,
            'work_date' => $workDate,
            'total_schedules' => $schedules->count(),
            'remaining_slots' => $remainingSlots,
            'next_queue_number' => ((int) $maxQueue) + 1,
            'recommended_schedule_id' => $firstBookable['schedule_id'] ?? null,
            'is_bookable' => $firstBookable !== null && $remainingSlots > 0,
            'unavailable_reason' => $unavailableReason,
        ];
    }

    /**
     * Đặt lịch khám / lấy số thứ tự theo Bác sĩ & Ngày (Cách A — tự động gán suất trống trong ngày, cấp STT ngay lập tức).
     *
     * @param  array<string, mixed>|null  $aiExtractedData
     * @return array{appointment: Appointment, is_duplicate_request: bool}
     *
     * @throws ValidationException
     */
    public function bookByDoctorAndDate(
        User $patient,
        int $doctorId,
        string $workDate,
        ?string $symptomDescription = null,
        ?array $aiExtractedData = null
    ): array {
        if (! $patient->hasCompleteBookingProfile()) {
            throw ValidationException::withMessages([
                'profile' => 'Hồ sơ của bạn chưa đủ thông tin bắt buộc (CCCD, Số điện thoại, Ngày sinh) theo quy định SC03.',
            ]);
        }

        $result = DB::transaction(function () use ($patient, $doctorId, $workDate, $symptomDescription, $aiExtractedData) {
            // Chống đăng ký trùng cùng bác sĩ trong cùng ngày (Idempotency)
            /** @var Appointment|null $existingSameDoctorDate */
            $existingSameDoctorDate = Appointment::where('patient_id', $patient->id)
                ->where('doctor_id', $doctorId)
                ->whereDate('appointment_date', $workDate)
                ->active()
                ->first();

            if ($existingSameDoctorDate) {
                return [
                    'appointment' => $existingSameDoctorDate->load(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'patient', 'schedule']),
                    'is_duplicate_request' => true,
                ];
            }

            // Tìm suất khám còn trống đầu tiên trong ngày của bác sĩ (bỏ qua ngày nghỉ / đã qua giờ)
            $candidateSchedules = Schedule::with(['doctor.specialty', 'clinic'])
                ->where('doctor_id', $doctorId)
                ->whereDate('work_date', $workDate)
                ->where('is_day_off', false)
                ->where('status', Schedule::STATUS_AVAILABLE)
                ->orderBy('start_time')
                ->lockForUpdate()
                ->get();

            /** @var Schedule|null $selectedSchedule */
            $selectedSchedule = null;
            $selectedActiveCount = 0;

            foreach ($candidateSchedules as $candidate) {
                $startDateTime = Carbon::parse($candidate->work_date->format('Y-m-d').' '.$candidate->start_time);
                if (! $startDateTime->isFuture()) {
                    continue;
                }

                $activeCount = Appointment::where('schedule_id', $candidate->schedule_id)
                    ->active()
                    ->lockForUpdate()
                    ->count();

                if ($activeCount < $candidate->max_patients) {
                    $selectedSchedule = $candidate;
                    $selectedActiveCount = $activeCount;
                    break;
                }
            }

            if (! $selectedSchedule) {
                throw ValidationException::withMessages([
                    'work_date' => 'Bác sĩ không còn lượt tiếp nhận khả dụng trong ngày đã chọn. Vui lòng chọn ngày hoặc bác sĩ khác.',
                ]);
            }

            $dateString = $selectedSchedule->work_date->format('Y-m-d');
            $appointmentCode = $this->generateUniqueAppointmentCode($selectedSchedule->work_date);
            $queueNumber = Appointment::nextQueueNumberForDoctorDate((int) $selectedSchedule->doctor_id, $dateString);

            $appointment = Appointment::create([
                'appointment_code' => $appointmentCode,
                'patient_id' => $patient->id,
                'doctor_id' => $selectedSchedule->doctor_id,
                'schedule_id' => $selectedSchedule->schedule_id,
                'appointment_date' => $dateString,
                'start_time' => $selectedSchedule->start_time,
                'queue_number' => $queueNumber,
                'status' => Appointment::STATUS_PENDING,
                'symptom_description' => $symptomDescription ? trim($symptomDescription) : null,
                'ai_extracted_data' => $aiExtractedData ? json_encode($aiExtractedData, JSON_UNESCAPED_UNICODE) : null,
            ]);

            if (($selectedActiveCount + 1) >= $selectedSchedule->max_patients) {
                $selectedSchedule->update(['status' => Schedule::STATUS_FULL]);
            }

            AuditLogService::record(
                action: 'appointment.booked',
                targetType: 'Appointment',
                targetId: $appointment->appointment_id,
                newValues: [
                    'appointment_code' => $appointment->appointment_code,
                    'doctor_id' => $appointment->doctor_id,
                    'schedule_id' => $appointment->schedule_id,
                    'appointment_date' => $dateString,
                    'start_time' => $selectedSchedule->start_time,
                    'queue_number' => $queueNumber,
                    'status' => Appointment::STATUS_PENDING,
                ],
                note: "Bệnh nhân đăng ký lấy số thứ tự #{$queueNumber} ({$appointment->appointment_code}).",
                actor: $patient
            );

            return [
                'appointment' => $appointment->load(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'patient', 'schedule']),
                'is_duplicate_request' => false,
            ];
        });

        if (! $result['is_duplicate_request']) {
            NotificationDispatcher::send(
                $result['appointment']->patient,
                new AppointmentBookedNotification($result['appointment'])
            );
        }

        return $result;
    }

    /**
     * Đặt lịch khám an toàn với DB Transaction & Lock For Update (SC03, LH01–LH06, LH15, LH17).
     *
     * @param  array<string, mixed>|null  $aiExtractedData
     * @return array{appointment: Appointment, is_duplicate_request: bool}
     *
     * @throws ValidationException
     */
    public function book(
        User $patient,
        int $scheduleId,
        ?string $symptomDescription = null,
        ?array $aiExtractedData = null
    ): array {
        if (! $patient->hasCompleteBookingProfile()) {
            throw ValidationException::withMessages([
                'profile' => 'Hồ sơ của bạn chưa đủ thông tin bắt buộc (CCCD, Số điện thoại, Ngày sinh) theo quy định SC03.',
            ]);
        }

        $result = DB::transaction(function () use ($patient, $scheduleId, $symptomDescription, $aiExtractedData) {
            // Khóa bản ghi khung giờ ở tầng DB để chống Race Condition (LH05)
            /** @var Schedule|null $schedule */
            $schedule = Schedule::with(['doctor.specialty', 'clinic'])
                ->where('schedule_id', $scheduleId)
                ->lockForUpdate()
                ->first();

            if (! $schedule) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Khung giờ khám không tồn tại trong hệ thống.',
                ]);
            }

            // Chống gửi lặp yêu cầu (Idempotency - LH06):
            // Nếu chính bệnh nhân này đã đặt thành công đúng khung giờ này rồi -> trả về phiếu hẹn hiện có
            /** @var Appointment|null $existingSameSlot */
            $existingSameSlot = Appointment::where('patient_id', $patient->id)
                ->where('schedule_id', $schedule->schedule_id)
                ->active()
                ->first();

            if ($existingSameSlot) {
                return [
                    'appointment' => $existingSameSlot->load(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'patient', 'schedule']),
                    'is_duplicate_request' => true,
                ];
            }

            // Kiểm tra ngày nghỉ / ca ngừng hoạt động (LH04)
            if ($schedule->is_day_off || $schedule->status === Schedule::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Khung giờ này thuộc ngày nghỉ hoặc ca khám đã ngừng hoạt động (LH04).',
                ]);
            }

            // Kiểm tra khung giờ đã bắt đầu hoặc trong quá khứ (LH03)
            $startDateTime = Carbon::parse($schedule->work_date->format('Y-m-d').' '.$schedule->start_time);
            if (! $startDateTime->isFuture()) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Không thể đặt lịch cho khung giờ đã bắt đầu hoặc trong quá khứ (LH03).',
                ]);
            }

            // Kiểm tra sức chứa khung giờ sau khi đã khóa bản ghi (LH05)
            $activeCount = Appointment::where('schedule_id', $schedule->schedule_id)
                ->active()
                ->lockForUpdate()
                ->count();

            if ($schedule->status === Schedule::STATUS_FULL || $activeCount >= $schedule->max_patients) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Rất tiếc, khung giờ này đã có người đặt hoặc đã đầy chỗ (LH05). Vui lòng chọn khung giờ khác.',
                ]);
            }

            // Kiểm tra bệnh nhân đã có lịch khám khác trùng ngày & giờ bắt đầu chưa (LH15)
            $hasOverlappingAppointment = Appointment::where('patient_id', $patient->id)
                ->whereDate('appointment_date', $schedule->work_date->format('Y-m-d'))
                ->where('start_time', $schedule->start_time)
                ->active()
                ->exists();

            if ($hasOverlappingAppointment) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Bạn đã có một lịch hẹn khác vào cùng khung giờ này, không thể đặt trùng thời gian khám (LH15).',
                ]);
            }

            // Tạo mã phiếu hẹn duy nhất (VD: SC-20261113-A1B2) và bốc số thứ tự khám kế tiếp
            $dateString = $schedule->work_date->format('Y-m-d');
            $appointmentCode = $this->generateUniqueAppointmentCode($schedule->work_date);
            $queueNumber = Appointment::nextQueueNumberForDoctorDate((int) $schedule->doctor_id, $dateString);

            $appointment = Appointment::create([
                'appointment_code' => $appointmentCode,
                'patient_id' => $patient->id,
                'doctor_id' => $schedule->doctor_id,
                'schedule_id' => $schedule->schedule_id,
                'appointment_date' => $dateString,
                'start_time' => $schedule->start_time,
                'queue_number' => $queueNumber,
                'status' => Appointment::STATUS_PENDING,
                'symptom_description' => $symptomDescription ? trim($symptomDescription) : null,
                'ai_extracted_data' => $aiExtractedData ? json_encode($aiExtractedData, JSON_UNESCAPED_UNICODE) : null,
            ]);

            // Cập nhật trạng thái khung giờ nếu đã đạt sức chứa tối đa
            if (($activeCount + 1) >= $schedule->max_patients) {
                $schedule->update(['status' => Schedule::STATUS_FULL]);
            }

            AuditLogService::record(
                action: 'appointment.booked',
                targetType: 'Appointment',
                targetId: $appointment->appointment_id,
                newValues: [
                    'appointment_code' => $appointment->appointment_code,
                    'doctor_id' => $appointment->doctor_id,
                    'schedule_id' => $appointment->schedule_id,
                    'appointment_date' => $schedule->work_date->format('Y-m-d'),
                    'start_time' => $schedule->start_time,
                    'status' => Appointment::STATUS_PENDING,
                ],
                note: "Bệnh nhân đặt lịch khám {$appointment->appointment_code}.",
                actor: $patient
            );

            return [
                'appointment' => $appointment->load(['doctor.user', 'doctor.specialty', 'doctor.clinic', 'patient', 'schedule']),
                'is_duplicate_request' => false,
            ];
        });

        if (! $result['is_duplicate_request']) {
            NotificationDispatcher::send(
                $patient,
                new AppointmentBookedNotification($result['appointment'])
            );
        }

        return $result;
    }

    /**
     * Sinh mã phiếu hẹn duy nhất theo định dạng SC-YYYYMMDD-XXXX.
     */
    protected function generateUniqueAppointmentCode(Carbon $workDate): string
    {
        $prefix = 'SC-'.$workDate->format('Ymd').'-';

        do {
            $code = $prefix.strtoupper(Str::random(4));
        } while (Appointment::where('appointment_code', $code)->exists());

        return $code;
    }
}
