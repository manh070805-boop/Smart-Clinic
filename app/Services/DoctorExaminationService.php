<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\User;
use App\Notifications\AppointmentTransferredNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorExaminationService
{
    /**
     * Lấy hồ sơ Bác sĩ gắn với tài khoản đang đăng nhập.
     *
     * @throws AuthorizationException
     */
    public function resolveDoctorProfile(User $user): Doctor
    {
        if (! $user->isDoctor() || ! $user->doctor) {
            throw new AuthorizationException('Chỉ Bác sĩ có hồ sơ chuyên môn hợp lệ mới được phép truy cập phân hệ khám bệnh.');
        }

        return $user->doctor->loadMissing(['specialty', 'clinic', 'user']);
    }

    /**
     * Lấy danh sách hàng đợi khám bệnh của chính Bác sĩ đang đăng nhập (UC_D01, PQ05).
     *
     * @param  array{date?: string|null, search?: string|null, status?: string|null}  $filters
     */
    public function getQueueAppointments(User $doctorUser, array $filters = []): Collection
    {
        $doctor = $this->resolveDoctorProfile($doctorUser);

        $date = array_key_exists('date', $filters)
            ? trim((string) $filters['date'])
            : Carbon::today()->toDateString();
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';

        $query = Appointment::with([
            'patient',
            'doctor.user',
            'doctor.specialty',
            'doctor.clinic',
            'schedule',
            'transferredFromDoctor.user',
            'transferredFromDoctor.specialty',
        ])
            ->where('doctor_id', $doctor->doctor_id);

        if ($date !== '') {
            $query->whereDate('appointment_date', $date);
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->search($search);
        }

        return $query
            ->orderByRaw("CASE status
                WHEN 'in_progress' THEN 1
                WHEN 'checked_in' THEN 2
                WHEN 'pending' THEN 3
                WHEN 'completed' THEN 4
                WHEN 'cancelled' THEN 5
                ELSE 6
            END")
            ->orderByRaw('CASE WHEN queue_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('queue_number')
            ->orderBy('appointment_date')
            ->orderBy('appointment_id')
            ->get();
    }

    /**
     * Thống kê nhanh hàng đợi trong ngày của Bác sĩ.
     *
     * @return array{total: int, pending: int, checked_in: int, in_progress: int, completed: int, cancelled: int}
     */
    public function getDailySummary(User $doctorUser, string $date): array
    {
        $doctor = $this->resolveDoctorProfile($doctorUser);

        $counts = Appointment::where('doctor_id', $doctor->doctor_id)
            ->whereDate('appointment_date', $date)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total' => (int) $counts->sum(),
            'pending' => (int) ($counts[Appointment::STATUS_PENDING] ?? 0),
            'checked_in' => (int) ($counts[Appointment::STATUS_CHECKED_IN] ?? 0),
            'in_progress' => (int) ($counts[Appointment::STATUS_IN_PROGRESS] ?? 0),
            'completed' => (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0),
            'cancelled' => (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0),
        ];
    }

    /**
     * Bắt đầu khám bệnh: chỉ cho phép chuyển từ checked_in -> in_progress (UC_D02, PQ05–PQ06, SC04 mục 3).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function startExam(User $actor, Appointment $appointment): Appointment
    {
        $doctor = $this->resolveDoctorProfile($actor);

        return DB::transaction(function () use ($actor, $doctor, $appointment) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'schedule'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedAppointment->doctor_id !== (int) $doctor->doctor_id) {
                throw new AuthorizationException('Bạn không có quyền thao tác trên lượt khám của bác sĩ khác (PQ06).');
            }

            if ($lockedAppointment->status === Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'appointment' => 'Không thể bắt đầu khám khi bệnh nhân chưa được Lễ tân tiếp nhận (Check-in) theo quy định SC04.',
                ]);
            }

            if ($lockedAppointment->status !== Appointment::STATUS_CHECKED_IN) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể bắt đầu khám cho lịch hẹn đang ở trạng thái Đã tiếp nhận (Checked-in).',
                ]);
            }

            $startedAt = Carbon::now();

            $lockedAppointment->update([
                'status' => Appointment::STATUS_IN_PROGRESS,
                'exam_started_at' => $startedAt,
            ]);

            AuditLogService::record(
                action: 'appointment.exam_started',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: ['status' => Appointment::STATUS_CHECKED_IN],
                newValues: [
                    'status' => Appointment::STATUS_IN_PROGRESS,
                    'exam_started_at' => $startedAt->toIso8601String(),
                ],
                note: "Bác sĩ bắt đầu khám {$lockedAppointment->appointment_code}.",
                actor: $actor
            );

            return $lockedAppointment->fresh(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);
        });
    }

    /**
     * Chuẩn hóa payload chi tiết lượt khám cho modal Xem chi tiết & Xử lý (dùng chung cho Dashboard và Hàng đợi).
     *
     * @param  array<int, array<int, array<string, mixed>>>  $patientHistoryMap
     * @return array<string, mixed>
     */
    public function buildAppointmentModalPayload(Appointment $appointment, array $patientHistoryMap = []): array
    {
        $aiData = $appointment->ai_extracted_data
            ? json_decode($appointment->ai_extracted_data, true)
            : null;
        $rawAiSymptoms = $aiData['extracted_symptoms']
            ?? ($aiData['matched_symptoms'] ?? null);
        $aiSymptoms = is_array($rawAiSymptoms) ? $rawAiSymptoms : [];
        $aiSpecialty = $aiData['recommended_specialty']['specialty_name'] ?? ($aiData['recommended_specialty'] ?? null);
        $aiReason = $aiData['recommended_specialty']['confidence_reason'] ?? null;

        $pastHistory = collect($patientHistoryMap[$appointment->patient_id] ?? [])
            ->reject(fn ($h) => (int) $h['appointment_id'] === (int) $appointment->appointment_id)
            ->values()
            ->all();

        return [
            'appointment_code' => $appointment->appointment_code,
            'status' => $appointment->status,
            'can_transfer' => in_array($appointment->status, [Appointment::STATUS_CHECKED_IN, Appointment::STATUS_IN_PROGRESS], true),
            'start_url' => route('doctor.appointments.start', $appointment),
            'complete_url' => route('doctor.appointments.complete', $appointment),
            'transfer_url' => route('doctor.appointments.transfer', $appointment),
            'patient_name' => $appointment->patient?->name,
            'patient_dob' => $appointment->patient?->dob?->format('d/m/Y') ?? 'Chưa cập nhật',
            'patient_phone' => $appointment->patient?->phone ?? 'Chưa cập nhật',
            'patient_cccd' => $appointment->patient?->maskedCccd() ?? 'Chưa cập nhật',
            'appointment_time' => ($appointment->appointment_date?->format('d/m/Y') ?? '').' — '.substr((string) $appointment->start_time, 0, 5),
            'symptom_description' => $appointment->symptom_description ?: 'Bệnh nhân không khai báo mô tả triệu chứng trước khi đặt lịch.',
            'ai_symptoms' => $aiSymptoms,
            'ai_specialty' => is_string($aiSpecialty) ? $aiSpecialty : null,
            'ai_reason' => is_string($aiReason) ? $aiReason : null,
            'ai_source' => $aiData['analysis_mode'] ?? ($aiData['source'] ?? null),
            'examination_note' => $appointment->examination_note,
            'transferred_from_doctor' => $appointment->transferredFromDoctor?->user?->name,
            'transferred_from_specialty' => $appointment->transferredFromDoctor?->specialty?->specialty_name,
            'transferred_at' => $appointment->transferred_at?->format('H:i d/m/Y'),
            'transfer_reason' => $appointment->transfer_reason,
            'past_history' => $pastHistory,
        ];
    }

    /**
     * Lấy danh sách chuyên khoa khác cùng các bác sĩ đang hoạt động để phục vụ phân tuyến khi bệnh nhân chọn nhầm khoa.
     *
     * @return array<int, array{specialty_id: int, specialty_name: string, doctors: array<int, array{doctor_id: int, name: string, clinic_name: string}>}>
     */
    public function getTransferOptions(Doctor $currentDoctor): array
    {
        return Specialty::with([
            'doctors' => fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->where('is_active', true))
                ->with(['user', 'clinic'])
                ->orderBy('doctor_id'),
        ])
            ->where('specialty_id', '!=', $currentDoctor->specialty_id)
            ->orderBy('specialty_name')
            ->get()
            ->filter(fn (Specialty $sp) => $sp->doctors->isNotEmpty())
            ->map(fn (Specialty $sp) => [
                'specialty_id' => $sp->specialty_id,
                'specialty_name' => $sp->specialty_name,
                'doctors' => $sp->doctors->map(fn (Doctor $doc) => [
                    'doctor_id' => $doc->doctor_id,
                    'name' => trim(($doc->degree ? $doc->degree.' ' : '').($doc->user?->name ?? 'Bác sĩ')),
                    'clinic_name' => $doc->clinic?->clinic_name ?? 'Smart Clinic',
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Phân tuyến / Chuyển bệnh nhân sang chuyên khoa khác khi phát hiện chọn nhầm khoa (Linh hoạt - Cách 1).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function transferSpecialty(
        User $actor,
        Appointment $appointment,
        int $targetSpecialtyId,
        ?int $targetDoctorId = null,
        ?string $reason = null
    ): Appointment {
        $currentDoctor = $this->resolveDoctorProfile($actor);
        $cleanReason = trim((string) $reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'transfer_reason' => 'Vui lòng nhập lý do chuyển chuyên khoa.',
            ]);
        }

        $result = DB::transaction(function () use ($actor, $currentDoctor, $appointment, $targetSpecialtyId, $targetDoctorId, $cleanReason) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'schedule'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedAppointment->doctor_id !== (int) $currentDoctor->doctor_id) {
                throw new AuthorizationException('Bạn không có quyền chuyển chuyên khoa cho lượt khám của bác sĩ khác (PQ06).');
            }

            if (! in_array($lockedAppointment->status, [Appointment::STATUS_CHECKED_IN, Appointment::STATUS_IN_PROGRESS], true)) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể chuyển chuyên khoa cho bệnh nhân đang Chờ khám (Checked-in) hoặc Đang khám (In Progress).',
                ]);
            }

            $targetSpecialty = Specialty::find($targetSpecialtyId);
            if (! $targetSpecialty) {
                throw ValidationException::withMessages([
                    'target_specialty_id' => 'Chuyên khoa đích không tồn tại.',
                ]);
            }

            if ((int) $targetSpecialty->specialty_id === (int) $currentDoctor->specialty_id) {
                throw ValidationException::withMessages([
                    'target_specialty_id' => 'Vui lòng chọn chuyên khoa khác với chuyên khoa hiện tại của bạn.',
                ]);
            }

            $dateString = $lockedAppointment->appointment_date->format('Y-m-d');

            $eligibleDoctors = Doctor::with(['user', 'specialty', 'clinic'])
                ->where('specialty_id', $targetSpecialty->specialty_id)
                ->whereHas('user', fn ($q) => $q->where('is_active', true))
                ->orderBy('doctor_id')
                ->get();

            if ($eligibleDoctors->isEmpty()) {
                throw ValidationException::withMessages([
                    'target_specialty_id' => 'Chuyên khoa đích hiện chưa có bác sĩ đang hoạt động để tiếp nhận.',
                ]);
            }

            if ($targetDoctorId !== null) {
                $targetDoctor = $eligibleDoctors->firstWhere('doctor_id', $targetDoctorId);
                if (! $targetDoctor) {
                    throw ValidationException::withMessages([
                        'target_doctor_id' => 'Bác sĩ đích không hợp lệ hoặc không thuộc chuyên khoa đã chọn.',
                    ]);
                }
            } else {
                // Tự động chọn bác sĩ có lịch trống trong ngày, nếu không có thì chọn bác sĩ ít ca đang hoạt động nhất trong ngày
                $availableDoctorIds = Schedule::whereIn('doctor_id', $eligibleDoctors->pluck('doctor_id'))
                    ->whereDate('work_date', $dateString)
                    ->where('status', Schedule::STATUS_AVAILABLE)
                    ->where('is_day_off', false)
                    ->pluck('doctor_id')
                    ->unique();

                $candidatePool = $availableDoctorIds->isNotEmpty()
                    ? $eligibleDoctors->whereIn('doctor_id', $availableDoctorIds)
                    : $eligibleDoctors;

                $loadCounts = Appointment::whereIn('doctor_id', $candidatePool->pluck('doctor_id'))
                    ->whereDate('appointment_date', $dateString)
                    ->active()
                    ->selectRaw('doctor_id, COUNT(*) as total')
                    ->groupBy('doctor_id')
                    ->pluck('total', 'doctor_id');

                $targetDoctor = $candidatePool
                    ->sortBy(fn (Doctor $doc) => [(int) ($loadCounts[$doc->doctor_id] ?? 0), $doc->doctor_id])
                    ->first();
            }

            // Cách 1 (Linh hoạt): ưu tiên gắn khung giờ trống cùng ngày của bác sĩ đích; nếu không còn slot trống vẫn cho chuyển thẳng vào hàng đợi bác sĩ đích
            $oldScheduleId = (int) $lockedAppointment->schedule_id;
            $newScheduleId = $oldScheduleId;
            $newStartTime = $lockedAppointment->start_time;
            $assignedAvailableSchedule = null;

            $availableTargetSchedule = Schedule::where('doctor_id', $targetDoctor->doctor_id)
                ->whereDate('work_date', $dateString)
                ->where('status', Schedule::STATUS_AVAILABLE)
                ->where('is_day_off', false)
                ->orderByRaw('CASE WHEN start_time >= ? THEN 0 ELSE 1 END', [$lockedAppointment->start_time])
                ->orderBy('start_time')
                ->lockForUpdate()
                ->first();

            if ($availableTargetSchedule) {
                $targetActiveCount = Appointment::where('schedule_id', $availableTargetSchedule->schedule_id)
                    ->active()
                    ->lockForUpdate()
                    ->count();

                if ($targetActiveCount < $availableTargetSchedule->max_patients) {
                    $assignedAvailableSchedule = $availableTargetSchedule;
                    $newScheduleId = (int) $availableTargetSchedule->schedule_id;
                    $newStartTime = $availableTargetSchedule->start_time;
                }
            }

            if (! $assignedAvailableSchedule) {
                $fallbackTargetSchedule = Schedule::where('doctor_id', $targetDoctor->doctor_id)
                    ->whereDate('work_date', $dateString)
                    ->where('is_day_off', false)
                    ->where('status', '!=', Schedule::STATUS_CANCELLED)
                    ->orderByRaw('CASE WHEN start_time >= ? THEN 0 ELSE 1 END', [$lockedAppointment->start_time])
                    ->orderBy('start_time')
                    ->first();

                if ($fallbackTargetSchedule) {
                    $newScheduleId = (int) $fallbackTargetSchedule->schedule_id;
                }
            }

            // Cấp số thứ tự hàng đợi tiếp theo tại phòng khám của bác sĩ đích trong ngày
            $newQueueNumber = Appointment::nextQueueNumberForDoctorDate((int) $targetDoctor->doctor_id, $dateString);

            $oldDoctorName = $currentDoctor->user?->name ?? 'Bác sĩ';
            $oldSpecialtyName = $currentDoctor->specialty?->specialty_name ?? 'Chuyên khoa cũ';
            $newDoctorName = $targetDoctor->user?->name ?? 'Bác sĩ';
            $newSpecialtyName = $targetSpecialty->specialty_name;

            $oldValues = [
                'doctor_id' => $lockedAppointment->doctor_id,
                'specialty_id' => $currentDoctor->specialty_id,
                'schedule_id' => $lockedAppointment->schedule_id,
                'status' => $lockedAppointment->status,
                'queue_number' => $lockedAppointment->queue_number,
            ];

            $lockedAppointment->update([
                'doctor_id' => $targetDoctor->doctor_id,
                'schedule_id' => $newScheduleId,
                'start_time' => $newStartTime,
                'queue_number' => $newQueueNumber,
                'status' => Appointment::STATUS_CHECKED_IN,
                'exam_started_at' => null,
                'transferred_from_doctor_id' => $currentDoctor->doctor_id,
                'transferred_at' => Carbon::now(),
                'transfer_reason' => $cleanReason,
            ]);

            if ($newScheduleId !== $oldScheduleId) {
                $oldSchedule = Schedule::where('schedule_id', $oldScheduleId)->lockForUpdate()->first();
                if ($oldSchedule && ! $oldSchedule->is_day_off && $oldSchedule->status === Schedule::STATUS_FULL) {
                    $remainingActive = Appointment::where('schedule_id', $oldSchedule->schedule_id)
                        ->active()
                        ->count();
                    if ($remainingActive < $oldSchedule->max_patients) {
                        $oldSchedule->update(['status' => Schedule::STATUS_AVAILABLE]);
                    }
                }

                if ($assignedAvailableSchedule) {
                    $newActiveCount = Appointment::where('schedule_id', $assignedAvailableSchedule->schedule_id)
                        ->active()
                        ->count();
                    if ($newActiveCount >= $assignedAvailableSchedule->max_patients) {
                        $assignedAvailableSchedule->update(['status' => Schedule::STATUS_FULL]);
                    }
                }
            }

            AuditLogService::record(
                action: 'appointment.transferred_specialty',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: $oldValues,
                newValues: [
                    'doctor_id' => $targetDoctor->doctor_id,
                    'specialty_id' => $targetSpecialty->specialty_id,
                    'schedule_id' => $newScheduleId,
                    'status' => Appointment::STATUS_CHECKED_IN,
                    'queue_number' => $newQueueNumber,
                    'transfer_reason' => $cleanReason,
                ],
                note: "Chuyển chuyên khoa phiếu hẹn {$lockedAppointment->appointment_code} từ {$oldSpecialtyName} ({$oldDoctorName}) sang {$newSpecialtyName} ({$newDoctorName}). Lý do: {$cleanReason}",
                actor: $actor
            );

            $updated = $lockedAppointment->fresh([
                'patient',
                'doctor.user',
                'doctor.specialty',
                'doctor.clinic',
                'schedule',
                'transferredFromDoctor.user',
                'transferredFromDoctor.specialty',
            ]);

            return [
                'appointment' => $updated,
                'from_specialty' => $oldSpecialtyName,
                'from_doctor' => $oldDoctorName,
                'to_specialty' => $newSpecialtyName,
                'to_doctor' => $newDoctorName,
            ];
        });

        /** @var Appointment $updatedAppointment */
        $updatedAppointment = $result['appointment'];

        NotificationDispatcher::send(
            $updatedAppointment->patient,
            new AppointmentTransferredNotification(
                appointment: $updatedAppointment,
                fromSpecialtyName: $result['from_specialty'],
                fromDoctorName: $result['from_doctor'],
                toSpecialtyName: $result['to_specialty'],
                toDoctorName: $result['to_doctor'],
                reason: $cleanReason,
                forTargetDoctor: false
            )
        );

        NotificationDispatcher::send(
            $updatedAppointment->doctor?->user,
            new AppointmentTransferredNotification(
                appointment: $updatedAppointment,
                fromSpecialtyName: $result['from_specialty'],
                fromDoctorName: $result['from_doctor'],
                toSpecialtyName: $result['to_specialty'],
                toDoctorName: $result['to_doctor'],
                reason: $cleanReason,
                forTargetDoctor: true
            )
        );

        return $updatedAppointment;
    }

    /**
     * Lấy nhanh tối đa $limitPerPatient lượt khám Completed gần nhất theo từng bệnh nhân trong hàng đợi (1 query, tránh N+1).
     *
     * @param  Collection<int, Appointment>  $appointments
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getPatientCompletedHistoryMap(Collection $appointments, int $limitPerPatient = 5): array
    {
        $patientIds = $appointments->pluck('patient_id')->filter()->unique()->values()->all();
        if (empty($patientIds)) {
            return [];
        }

        $completed = Appointment::with(['doctor.user', 'doctor.specialty'])
            ->whereIn('patient_id', $patientIds)
            ->where('status', Appointment::STATUS_COMPLETED)
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->orderByDesc('appointment_id')
            ->get();

        $map = [];
        foreach ($completed->groupBy('patient_id') as $patientId => $items) {
            $map[(int) $patientId] = $items->take($limitPerPatient)->map(fn (Appointment $item) => [
                'appointment_id' => $item->appointment_id,
                'appointment_code' => $item->appointment_code,
                'date_label' => ($item->appointment_date?->format('d/m/Y') ?? '').' • '.substr((string) $item->start_time, 0, 5),
                'doctor_name' => $item->doctor?->user?->name ?? '—',
                'specialty_name' => $item->doctor?->specialty?->specialty_name ?? '—',
                'symptom_description' => $item->symptom_description,
                'examination_note' => $item->examination_note,
            ])->values()->all();
        }

        return $map;
    }

    /**
     * Hoàn tất lượt khám: chỉ cho phép chuyển từ in_progress -> completed kèm ghi chú kết quả tóm tắt (UC_D02, PQ05–PQ06, SC04 mục 3).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function completeExam(User $actor, Appointment $appointment, ?string $examinationNote = null): Appointment
    {
        $doctor = $this->resolveDoctorProfile($actor);
        $cleanNote = $examinationNote !== null && trim($examinationNote) !== '' ? trim($examinationNote) : null;

        return DB::transaction(function () use ($actor, $doctor, $appointment, $cleanNote) {
            /** @var Appointment $lockedAppointment */
            $lockedAppointment = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'schedule'])
                ->where('appointment_id', $appointment->appointment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedAppointment->doctor_id !== (int) $doctor->doctor_id) {
                throw new AuthorizationException('Bạn không có quyền hoàn tất lượt khám của bác sĩ khác (PQ06).');
            }

            if ($lockedAppointment->status === Appointment::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'appointment' => 'Lượt khám này đã được hoàn thành trước đó và không thể thay đổi trạng thái (SC04).',
                ]);
            }

            if ($lockedAppointment->status !== Appointment::STATUS_IN_PROGRESS) {
                throw ValidationException::withMessages([
                    'appointment' => 'Chỉ có thể hoàn tất lượt khám đang ở trạng thái Đang khám (In Progress) theo quy định SC04.',
                ]);
            }

            $lockedAppointment->update([
                'status' => Appointment::STATUS_COMPLETED,
                'examination_note' => $cleanNote,
            ]);

            $newAuditValues = ['status' => Appointment::STATUS_COMPLETED];
            if ($cleanNote !== null) {
                $newAuditValues['examination_note'] = $cleanNote;
            }

            AuditLogService::record(
                action: 'appointment.exam_completed',
                targetType: 'Appointment',
                targetId: $lockedAppointment->appointment_id,
                oldValues: ['status' => Appointment::STATUS_IN_PROGRESS],
                newValues: $newAuditValues,
                note: "Bác sĩ hoàn tất lượt khám {$lockedAppointment->appointment_code}.",
                actor: $actor
            );

            return $lockedAppointment->fresh(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']);
        });
    }
}
