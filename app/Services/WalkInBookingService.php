<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\AppointmentBookedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalkInBookingService
{
    public const DEFAULT_WALKIN_PASSWORD = '123456';

    /**
     * Lễ tân tạo lịch vãng lai tại quầy cho bệnh nhân cũ (theo CCCD) hoặc bệnh nhân mới (Task 16 / SC23).
     *
     * @param  array{
     *     schedule_id: int,
     *     name: string,
     *     cccd: string,
     *     phone: string,
     *     dob: string,
     *     email?: ?string,
     *     symptom_description?: ?string,
     *     check_in_now?: bool
     * }  $data
     * @return array{appointment: Appointment, patient: User, is_new_patient: bool}
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createWalkIn(User $actor, array $data): array
    {
        if (! $actor->isReceptionist()) {
            throw new AuthorizationException('Chỉ nhân viên Lễ tân mới có quyền tạo lịch khám vãng lai tại quầy.');
        }

        $cccd = trim($data['cccd']);
        $phone = trim($data['phone']);
        $name = trim($data['name']);
        $dob = trim($data['dob']);
        $rawEmail = isset($data['email']) ? trim((string) $data['email']) : '';
        $symptom = isset($data['symptom_description']) ? trim((string) $data['symptom_description']) : null;
        $checkInNow = (bool) ($data['check_in_now'] ?? true);

        $result = DB::transaction(function () use ($actor, $data, $cccd, $phone, $name, $dob, $rawEmail, $symptom, $checkInNow) {
            /** @var Schedule|null $schedule */
            $schedule = null;
            $activeCount = 0;

            if (! empty($data['schedule_id'])) {
                $schedule = Schedule::with(['doctor.user', 'doctor.specialty', 'clinic'])
                    ->where('schedule_id', (int) $data['schedule_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $schedule) {
                    throw ValidationException::withMessages([
                        'schedule_id' => 'Khung giờ khám không tồn tại.',
                    ]);
                }

                if ($schedule->is_day_off || $schedule->status === Schedule::STATUS_CANCELLED) {
                    throw ValidationException::withMessages([
                        'schedule_id' => 'Khung giờ này thuộc ca nghỉ đột xuất hoặc đã đóng (LH04).',
                    ]);
                }

                if ($schedule->work_date && $schedule->work_date->lt(Carbon::today())) {
                    throw ValidationException::withMessages([
                        'schedule_id' => 'Không thể tạo lịch vãng lai cho ngày trong quá khứ (LH03).',
                    ]);
                }

                $activeCount = Appointment::where('schedule_id', $schedule->schedule_id)
                    ->active()
                    ->lockForUpdate()
                    ->count();

                if ($schedule->status === Schedule::STATUS_FULL || $activeCount >= $schedule->max_patients) {
                    throw ValidationException::withMessages([
                        'schedule_id' => 'Khung giờ này vừa đầy chỗ (LH05). Vui lòng chọn khung giờ khác.',
                    ]);
                }
            } else {
                $targetDoctorId = (int) ($data['doctor_id'] ?? 0);
                $targetWorkDate = trim((string) ($data['work_date'] ?? ''));

                if ($targetWorkDate !== '' && Carbon::parse($targetWorkDate)->lt(Carbon::today())) {
                    throw ValidationException::withMessages([
                        'work_date' => 'Không thể tạo lịch vãng lai cho ngày trong quá khứ (LH03).',
                    ]);
                }

                $candidates = Schedule::with(['doctor.user', 'doctor.specialty', 'clinic'])
                    ->where('doctor_id', $targetDoctorId)
                    ->whereDate('work_date', $targetWorkDate)
                    ->where('status', Schedule::STATUS_AVAILABLE)
                    ->where('is_day_off', false)
                    ->orderBy('start_time')
                    ->lockForUpdate()
                    ->get();

                foreach ($candidates as $candidate) {
                    $cnt = Appointment::where('schedule_id', $candidate->schedule_id)
                        ->active()
                        ->lockForUpdate()
                        ->count();
                    if ($cnt < $candidate->max_patients) {
                        $schedule = $candidate;
                        $activeCount = $cnt;
                        break;
                    }
                }

                if (! $schedule) {
                    throw ValidationException::withMessages([
                        'work_date' => 'Bác sĩ không còn lượt tiếp nhận trống trong ngày đã chọn. Vui lòng chọn bác sĩ hoặc ngày khác.',
                    ]);
                }
            }

            // Tìm bệnh nhân theo CCCD trước; nếu chưa có nhưng trùng Email của tài khoản Patient chưa có CCCD thì tự gắn & hoàn thiện hồ sơ
            $patient = User::with('role')->where('cccd', $cccd)->first();
            $isNewPatient = false;

            if (! $patient && $rawEmail !== '') {
                $existingByEmail = User::with('role')->where('email', strtolower($rawEmail))->first();

                if ($existingByEmail) {
                    if (! $existingByEmail->isPatient()) {
                        throw ValidationException::withMessages([
                            'email' => 'Email này thuộc tài khoản nhân sự hệ thống, không thể dùng cho hồ sơ bệnh nhân vãng lai.',
                        ]);
                    }

                    if (! empty($existingByEmail->cccd)) {
                        throw ValidationException::withMessages([
                            'email' => 'Email này đã gắn với một bệnh nhân có số CCCD khác. Vui lòng kiểm tra lại CCCD hoặc để trống ô Email.',
                        ]);
                    }

                    $existingByEmail->update([
                        'cccd' => $cccd,
                        'phone' => $existingByEmail->phone ?: $phone,
                        'dob' => $existingByEmail->dob ?: $dob,
                        'name' => $existingByEmail->name ?: $name,
                    ]);

                    $patient = $existingByEmail->fresh('role');
                }
            }

            if (! $patient) {
                $patientRole = Role::where('role_name', Role::ROLE_PATIENT)->firstOrFail();
                $email = $rawEmail !== '' ? strtolower($rawEmail) : "walkin.{$cccd}@smartclinic.local";

                // shortcut: mật khẩu khởi tạo mặc định cho tài khoản vãng lai do Lễ tân tạo tại quầy (phù hợp demo đồ án)
                $patient = User::create([
                    'role_id' => $patientRole->role_id,
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make(self::DEFAULT_WALKIN_PASSWORD),
                    'cccd' => $cccd,
                    'phone' => $phone,
                    'dob' => $dob,
                    'is_active' => true,
                ]);

                $isNewPatient = true;
            } elseif (! $patient->is_active) {
                throw ValidationException::withMessages([
                    'cccd' => 'Tài khoản bệnh nhân gắn với hồ sơ này đang bị khóa, không thể đặt lịch.',
                ]);
            }

            $dateString = $schedule->work_date->format('Y-m-d');

            $hasOverlap = Appointment::where('patient_id', $patient->id)
                ->whereDate('appointment_date', $dateString)
                ->where('start_time', $schedule->start_time)
                ->active()
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Bệnh nhân đã có một lịch hẹn khác vào cùng khung giờ này (LH15).',
                ]);
            }

            // Luôn bốc STT kế tiếp ngay lúc tạo phiếu vãng lai (chung 1 dãy số thứ tự với đơn đặt online)
            $queueNumber = Appointment::nextQueueNumberForDoctorDate((int) $schedule->doctor_id, $dateString);
            $status = $checkInNow ? Appointment::STATUS_CHECKED_IN : Appointment::STATUS_PENDING;

            $code = $this->generateUniqueCode($schedule->work_date);

            $appointment = Appointment::create([
                'appointment_code' => $code,
                'patient_id' => $patient->id,
                'doctor_id' => $schedule->doctor_id,
                'schedule_id' => $schedule->schedule_id,
                'appointment_date' => $dateString,
                'start_time' => $schedule->start_time,
                'queue_number' => $queueNumber,
                'status' => $status,
                'symptom_description' => $symptom !== '' ? $symptom : null,
            ]);

            if (($activeCount + 1) >= $schedule->max_patients) {
                $schedule->update(['status' => Schedule::STATUS_FULL]);
            }

            AuditLogService::record(
                action: 'appointment.walk_in_booked',
                targetType: 'Appointment',
                targetId: $appointment->appointment_id,
                newValues: [
                    'appointment_code' => $appointment->appointment_code,
                    'doctor_id' => $appointment->doctor_id,
                    'schedule_id' => $appointment->schedule_id,
                    'appointment_date' => $dateString,
                    'start_time' => $schedule->start_time,
                    'status' => $status,
                    'queue_number' => $queueNumber,
                ],
                note: "Lễ tân tạo lịch vãng lai {$appointment->appointment_code}".($queueNumber ? " (Check-in ngay STT #{$queueNumber})" : '').'.',
                actor: $actor
            );

            return [
                'appointment' => $appointment->load(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic', 'schedule']),
                'patient' => $patient,
                'is_new_patient' => $isNewPatient,
            ];
        });

        NotificationDispatcher::send(
            $result['patient'],
            new AppointmentBookedNotification($result['appointment'])
        );

        return $result;
    }

    private function generateUniqueCode(Carbon $workDate): string
    {
        $prefix = 'SC-'.$workDate->format('Ymd').'-';

        for ($i = 0; $i < 10; $i++) {
            $code = $prefix.strtoupper(Str::random(4));
            if (! Appointment::where('appointment_code', $code)->exists()) {
                return $code;
            }
        }

        return $prefix.strtoupper(Str::random(6));
    }
}
