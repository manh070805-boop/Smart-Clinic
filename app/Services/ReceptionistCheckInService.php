<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceptionistCheckInService
{
    /**
     * Tra cứu danh sách lịch hẹn theo ngày và từ khóa tìm kiếm (Mã phiếu hẹn / CCCD / SĐT / Tên bệnh nhân) (UC_R01).
     *
     * @param  array{date?: string|null, search?: string|null, status?: string|null, doctor_id?: int|string|null}  $filters
     */
    public function getAppointmentsForReceptionist(array $filters = []): Collection
    {
        $date = $filters['date'] ?? Carbon::today()->toDateString();
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        $doctorId = ! empty($filters['doctor_id']) ? (int) $filters['doctor_id'] : null;

        $query = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);

        if ($date !== '') {
            $query->whereDate('appointment_date', $date);
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }

        if ($search !== '') {
            $query->search($search);
        }

        return $query
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->orderByRaw('CASE WHEN queue_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('queue_number')
            ->orderBy('appointment_id')
            ->get();
    }

    /**
     * Lấy danh sách các lịch hẹn bị ảnh hưởng do bác sĩ nghỉ đột xuất (is_affected_by_leave = true) (UC_R04, LH16).
     */
    public function getAffectedByLeaveAppointments(?string $search = null): Collection
    {
        $search = $search ? trim($search) : '';

        $query = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule', 'leaveContactedBy'])
            ->where('is_affected_by_leave', true);

        if ($search !== '') {
            $query->search($search);
        }

        return $query
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->orderBy('appointment_id')
            ->get();
    }

    /**
     * Thống kê nhanh số lượng lịch hẹn theo ngày phục vụ Bàn Lễ tân.
     *
     * @return array{total: int, pending: int, checked_in: int, in_progress: int, completed: int, cancelled: int, affected_by_leave: int}
     */
    public function getDailySummary(string $date): array
    {
        $counts = Appointment::whereDate('appointment_date', $date)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $affectedCount = Appointment::where('is_affected_by_leave', true)
            ->where('status', Appointment::STATUS_PENDING)
            ->count();

        return [
            'total' => (int) $counts->sum(),
            'pending' => (int) ($counts[Appointment::STATUS_PENDING] ?? 0),
            'checked_in' => (int) ($counts[Appointment::STATUS_CHECKED_IN] ?? 0),
            'in_progress' => (int) ($counts[Appointment::STATUS_IN_PROGRESS] ?? 0),
            'completed' => (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0),
            'cancelled' => (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0),
            'affected_by_leave' => $affectedCount,
        ];
    }

    /**
     * Tiếp nhận bệnh nhân tại quầy (Check-in):
     * - Chuyển trạng thái từ pending -> checked_in (UC_R02, PQ07, SC04)
     * - Cấp số thứ tự hàng đợi (queue_number) tăng dần theo Bác sĩ trong ngày.
     */
    public function checkIn(User $actor, Appointment $appointment): Appointment
    {
        if (! $actor->isReceptionist()) {
            throw new AuthorizationException('Chỉ nhân viên Lễ tân mới có quyền tiếp nhận bệnh nhân (PQ07).');
        }

        return DB::transaction(function () use ($actor, $appointment) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['schedule', 'doctor.user', 'patient'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAppointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể tiếp nhận lịch hẹn đang ở trạng thái Chờ khám (Pending).',
                ]);
            }

            if (
                $lockedAppointment->is_affected_by_leave
                || $lockedAppointment->schedule?->is_day_off
                || $lockedAppointment->schedule?->status === Schedule::STATUS_CANCELLED
            ) {
                throw ValidationException::withMessages([
                    'appointment' => 'Lịch hẹn này thuộc ca khám bác sĩ nghỉ đột xuất, không thể tiếp nhận. Vui lòng hỗ trợ bệnh nhân đổi lịch (LH16).',
                ]);
            }

            $dateString = Carbon::parse($lockedAppointment->appointment_date)->format('Y-m-d');

            // Giữ nguyên STT đã bốc lúc đăng ký online để người đăng ký trước luôn giữ quyền ưu tiên; chỉ cấp mới nếu phiếu cũ chưa có STT
            $assignedQueueNumber = $lockedAppointment->queue_number
                ?? Appointment::nextQueueNumberForDoctorDate((int) $lockedAppointment->doctor_id, $dateString);

            $lockedAppointment->update([
                'status' => Appointment::STATUS_CHECKED_IN,
                'queue_number' => $assignedQueueNumber,
            ]);

            AuditLogService::record(
                action: 'appointment.checked_in',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: ['status' => Appointment::STATUS_PENDING],
                newValues: ['status' => Appointment::STATUS_CHECKED_IN, 'queue_number' => $assignedQueueNumber],
                note: "Lễ tân tiếp nhận {$lockedAppointment->appointment_code} (STT #{$assignedQueueNumber}).",
                actor: $actor
            );

            return $lockedAppointment->fresh(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);
        });
    }

    /**
     * Tiếp nhận nhanh qua mã QR tại quầy Lễ tân (Cách 2 song song với tiếp nhận thủ công — UC_R02, PQ07).
     *
     * @return array{appointment: Appointment, already_checked_in: bool, message: string}
     */
    public function checkInByQrCode(User $actor, string $rawPayload): array
    {
        if (! $actor->isReceptionist()) {
            throw new AuthorizationException('Chỉ nhân viên Lễ tân mới có quyền tiếp nhận bệnh nhân (PQ07).');
        }

        $trimmed = trim($rawPayload);
        $code = preg_match('/SC-[A-Z0-9-]+/i', $trimmed, $matches) === 1
            ? strtoupper($matches[0])
            : strtoupper($trimmed);

        if ($code === '') {
            throw ValidationException::withMessages([
                'qr_code' => 'Vui lòng quét hoặc nhập mã phiếu hẹn hợp lệ.',
            ]);
        }

        $appointment = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule'])
            ->where('appointment_code', $code)
            ->first();

        if (! $appointment) {
            throw ValidationException::withMessages([
                'qr_code' => "Không tìm thấy phiếu hẹn nào khớp với mã \"{$code}\".",
            ]);
        }

        if ($appointment->status === Appointment::STATUS_CHECKED_IN) {
            return [
                'appointment' => $appointment,
                'already_checked_in' => true,
                'message' => "Phiếu hẹn {$appointment->appointment_code} ({$appointment->patient?->name}) đã được tiếp nhận trước đó — Số thứ tự hàng đợi: #{$appointment->queue_number}.",
            ];
        }

        $updated = $this->checkIn($actor, $appointment);

        return [
            'appointment' => $updated,
            'already_checked_in' => false,
            'message' => "Quét QR thành công! Đã tiếp nhận {$updated->patient?->name} ({$updated->appointment_code}) — Số thứ tự hàng đợi: #{$updated->queue_number}.",
        ];
    }

    /**
     * Đánh dấu vắng mặt (No-show) khi bệnh nhân đến muộn >= 15 phút so với giờ bắt đầu khám (UC_R03, SC04 mục 4):
     * - Chỉ cho phép khi trạng thái là pending và thời gian hiện tại >= start_time + 15 phút.
     * - Chuyển trạng thái sang cancelled với lý do 'Vắng mặt (No-show)'.
     * - Giải phóng lại khung giờ khám nếu khung giờ đang ở trạng thái full.
     */
    public function markNoShow(User $actor, Appointment $appointment): Appointment
    {
        if (! $actor->isReceptionist()) {
            throw new AuthorizationException('Chỉ nhân viên Lễ tân mới có quyền đánh dấu vắng mặt.');
        }

        return DB::transaction(function () use ($actor, $appointment) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['schedule', 'doctor.user', 'patient'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAppointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể đánh dấu vắng mặt cho lịch hẹn đang ở trạng thái Chờ khám (Pending).',
                ]);
            }

            if (! $lockedAppointment->isNoShowEligible()) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chưa đủ điều kiện đánh dấu vắng mặt. Chỉ được phép đánh dấu vắng mặt khi đã quá giờ bắt đầu khám từ 15 phút trở lên (SC04).',
                ]);
            }

            $lockedAppointment->update([
                'status' => Appointment::STATUS_CANCELLED,
                'cancel_reason' => 'Vắng mặt (No-show)',
            ]);

            Schedule::releaseSlotIfAvailable($lockedAppointment->schedule_id);

            AuditLogService::record(
                action: 'appointment.no_show',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: ['status' => Appointment::STATUS_PENDING],
                newValues: ['status' => Appointment::STATUS_CANCELLED, 'cancel_reason' => 'Vắng mặt (No-show)'],
                note: "Lễ tân đánh dấu vắng mặt {$lockedAppointment->appointment_code}.",
                actor: $actor
            );

            return $lockedAppointment->fresh(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);
        });
    }

    /**
     * Đánh dấu Lễ tân đã gọi điện liên hệ hỗ trợ bệnh nhân bị ảnh hưởng nghỉ đột xuất (UC_R04, LH16).
     */
    public function markLeaveContacted(User $actor, Appointment $appointment, ?string $supportNote = null): Appointment
    {
        if (! $actor->isReceptionist()) {
            throw new AuthorizationException('Chỉ nhân viên Lễ tân mới có quyền xác nhận đã liên hệ hỗ trợ.');
        }

        $cleanNote = $supportNote !== null && trim($supportNote) !== '' ? trim($supportNote) : null;

        return DB::transaction(function () use ($actor, $appointment, $cleanNote) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['patient', 'doctor.user', 'leaveContactedBy'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedAppointment->is_affected_by_leave) {
                throw ValidationException::withMessages([
                    'appointment' => 'Lịch hẹn này không thuộc danh sách bị ảnh hưởng nghỉ đột xuất (LH16).',
                ]);
            }

            $lockedAppointment->update([
                'leave_contacted_at' => Carbon::now(),
                'leave_contacted_by' => $actor->id,
                'leave_support_note' => $cleanNote,
            ]);

            $newValues = ['leave_contacted_at' => $lockedAppointment->leave_contacted_at?->format('d/m/Y H:i')];
            if ($cleanNote !== null) {
                $newValues['leave_support_note'] = $cleanNote;
            }

            AuditLogService::record(
                action: 'appointment.leave_contacted',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                newValues: $newValues,
                note: "Lễ tân đã liên hệ hỗ trợ ca nghỉ đột xuất {$lockedAppointment->appointment_code}.",
                actor: $actor
            );

            return $lockedAppointment->fresh(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule', 'leaveContactedBy']);
        });
    }
}
