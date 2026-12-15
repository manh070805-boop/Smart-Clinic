<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Services\ReceptionistCheckInService;
use App\Services\WalkInBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function __construct(
        private readonly ReceptionistCheckInService $checkInService,
        private readonly WalkInBookingService $walkInBookingService
    ) {}

    /**
     * Màn hình Bàn Tiếp Đón Lễ Tân: Tra cứu lịch hẹn theo ngày, Tiếp nhận, Xử lý vắng mặt & Theo dõi nghỉ đột xuất (UC_R01–UC_R04).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:all,pending,checked_in,in_progress,completed,cancelled'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,doctor_id'],
            'tab' => ['nullable', 'string', 'in:daily,affected'],
        ]);

        $selectedDate = array_key_exists('date', $validated)
            ? (string) $validated['date']
            : Carbon::today()->toDateString();

        $search = $validated['search'] ?? '';
        $selectedStatus = $validated['status'] ?? 'all';
        $selectedDoctorId = $validated['doctor_id'] ?? null;
        $activeTab = $validated['tab'] ?? 'daily';

        $appointments = $this->checkInService->getAppointmentsForReceptionist([
            'date' => $selectedDate,
            'search' => $search,
            'status' => $selectedStatus,
            'doctor_id' => $selectedDoctorId,
        ]);

        $affectedAppointments = $this->checkInService->getAffectedByLeaveAppointments($search);
        $summary = $this->checkInService->getDailySummary($selectedDate !== '' ? $selectedDate : Carbon::today()->toDateString());
        $doctors = Doctor::with(['user', 'specialty'])->orderBy('doctor_id')->get();
        $today = Carbon::today();
        $walkInSchedules = Schedule::with(['doctor.user', 'doctor.specialty', 'clinic'])
            ->withCount([
                'appointments as active_appointments_count' => fn ($q) => $q->active(),
            ])
            ->where('status', Schedule::STATUS_AVAILABLE)
            ->where('is_day_off', false)
            ->whereDate('work_date', '>=', $today->toDateString())
            ->whereDate('work_date', '<=', $today->copy()->addDays(7)->toDateString())
            ->orderBy('work_date')
            ->orderBy('start_time')
            ->orderBy('doctor_id')
            ->get();

        $walkInSlotsData = $walkInSchedules->map(fn (Schedule $ws) => [
            'schedule_id' => $ws->schedule_id,
            'work_date' => $ws->work_date?->format('Y-m-d') ?? '',
            'work_date_label' => $ws->work_date?->format('d/m/Y') ?? '',
            'start_time' => substr((string) $ws->start_time, 0, 5),
            'end_time' => substr((string) $ws->end_time, 0, 5),
            'period' => substr((string) $ws->start_time, 0, 5) < '12:00' ? 'morning' : 'afternoon',
            'remaining_slots' => max(0, (int) $ws->max_patients - (int) $ws->active_appointments_count),
            'doctor_id' => $ws->doctor_id,
            'doctor_name' => trim(($ws->doctor?->degree ? $ws->doctor->degree.' ' : '').($ws->doctor?->user?->name ?? 'Bác sĩ')),
            'specialty_id' => $ws->doctor?->specialty_id,
            'specialty_name' => $ws->doctor?->specialty?->specialty_name ?? 'Đa khoa',
            'clinic_name' => $ws->clinic?->clinic_name ?? 'Smart Clinic',
        ])->values();

        // Tổng hợp theo (Bác sĩ + Ngày khám) để Lễ tân bốc số thứ tự trực tiếp theo Cách A (không cần chọn khung giờ 30 phút)
        $walkInMaxQueues = Appointment::whereDate('appointment_date', '>=', $today->toDateString())
            ->whereDate('appointment_date', '<=', $today->copy()->addDays(7)->toDateString())
            ->selectRaw('doctor_id, DATE(appointment_date) as work_date, MAX(queue_number) as max_queue')
            ->groupBy('doctor_id', 'work_date')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->doctor_id.'|'.$row->work_date => (int) ($row->max_queue ?? 0)]);

        $walkInDayOptions = $walkInSlotsData
            ->filter(fn (array $slot) => $slot['remaining_slots'] > 0)
            ->groupBy(fn (array $slot) => $slot['doctor_id'].'|'.$slot['work_date'])
            ->map(function ($group, $key) use ($walkInMaxQueues) {
                $first = $group->first();

                return [
                    'doctor_id' => $first['doctor_id'],
                    'doctor_name' => $first['doctor_name'],
                    'specialty_id' => $first['specialty_id'],
                    'specialty_name' => $first['specialty_name'],
                    'clinic_name' => $first['clinic_name'],
                    'work_date' => $first['work_date'],
                    'work_date_label' => $first['work_date_label'],
                    'remaining_slots' => (int) $group->sum('remaining_slots'),
                    'next_queue_number' => ((int) ($walkInMaxQueues[$key] ?? 0)) + 1,
                ];
            })
            ->values();

        return view('receptionist.check-in', [
            'appointments' => $appointments,
            'affectedAppointments' => $affectedAppointments,
            'summary' => $summary,
            'doctors' => $doctors,
            'walkInSchedules' => $walkInSchedules,
            'walkInSlotsData' => $walkInSlotsData,
            'walkInDayOptions' => $walkInDayOptions,
            'selectedDate' => $selectedDate,
            'search' => $search,
            'selectedStatus' => $selectedStatus,
            'selectedDoctorId' => $selectedDoctorId,
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * Tiếp nhận bệnh nhân tại quầy: Chuyển trạng thái pending -> checked_in & cấp số thứ tự queue_number (UC_R02, PQ07).
     */
    public function checkIn(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $updated = $this->checkInService->checkIn($request->user(), $appointment);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tiếp nhận bệnh nhân thành công.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->back()
            ->with(
                'success',
                "Đã tiếp nhận bệnh nhân {$updated->patient?->name} (Mã phiếu: {$updated->appointment_code}) — Số thứ tự hàng đợi: #{$updated->queue_number}."
            );
    }

    /**
     * Tiếp nhận nhanh bằng quét mã QR tại quầy Lễ tân (Cách 2 song song với tiếp nhận thủ công — UC_R02).
     */
    public function quickQrCheckIn(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:120'],
        ], [
            'qr_code.required' => 'Vui lòng quét hoặc nhập mã phiếu hẹn cần tiếp nhận.',
        ]);

        $result = $this->checkInService->checkInByQrCode($request->user(), $validated['qr_code']);
        $appointment = $result['appointment'];
        $appointmentDate = $appointment->appointment_date
            ? Carbon::parse($appointment->appointment_date)
            : null;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'already_checked_in' => $result['already_checked_in'],
                'message' => $result['message'],
                'data' => [
                    'appointment_id' => $appointment->appointment_id,
                    'appointment_code' => $appointment->appointment_code,
                    'status' => $appointment->status,
                    'queue_number' => $appointment->queue_number,
                    'patient_name' => $appointment->patient?->name,
                    'doctor_name' => $appointment->doctor?->user?->name,
                    'specialty_name' => $appointment->doctor?->specialty?->specialty_name,
                    'appointment_date' => $appointmentDate?->format('d/m/Y'),
                    'start_time' => substr((string) $appointment->start_time, 0, 5),
                ],
            ]);
        }

        return redirect()
            ->route('receptionist.checkin.index', [
                'date' => $appointmentDate?->format('Y-m-d'),
                'search' => $appointment->appointment_code,
            ])
            ->with('success', $result['message']);
    }

    /**
     * Đánh dấu vắng mặt (No-show) khi đã quá giờ bắt đầu khám >= 15 phút (UC_R03, SC04 mục 4).
     */
    public function markNoShow(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $updated = $this->checkInService->markNoShow($request->user(), $appointment);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã đánh dấu vắng mặt thành công.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->back()
            ->with(
                'success',
                "Đã đánh dấu vắng mặt (No-show) cho phiếu hẹn {$updated->appointment_code} và giải phóng khung giờ khám."
            );
    }

    /**
     * Xác nhận đã liên hệ hỗ trợ bệnh nhân bị ảnh hưởng do bác sĩ nghỉ đột xuất (UC_R04, LH16).
     */
    public function markLeaveContacted(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'leave_support_note' => ['nullable', 'string', 'max:500'],
        ], [
            'leave_support_note.max' => 'Ghi chú hỗ trợ không được vượt quá 500 ký tự.',
        ]);

        $updated = $this->checkInService->markLeaveContacted(
            $request->user(),
            $appointment,
            $validated['leave_support_note'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã ghi nhận liên hệ hỗ trợ bệnh nhân.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('receptionist.checkin.index', ['tab' => 'affected'])
            ->with(
                'success',
                "Đã ghi nhận liên hệ hỗ trợ cho phiếu hẹn {$updated->appointment_code} ({$updated->patient?->name})."
            );
    }

    /**
     * Đặt lịch vãng lai tại quầy (Walk-in Booking — Task 16 / SC23).
     */
    public function storeWalkIn(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'schedule_id' => ['nullable', 'required_without_all:doctor_id,work_date', 'integer', 'exists:schedules,schedule_id'],
            'doctor_id' => ['nullable', 'required_without:schedule_id', 'integer', 'exists:doctors,doctor_id'],
            'work_date' => ['nullable', 'required_without:schedule_id', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
            'cccd' => ['required', 'string', 'regex:/^\d{12}$/'],
            'phone' => ['required', 'string', 'regex:/^0\d{9,10}$/'],
            'dob' => ['required', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:255'],
            'symptom_description' => ['nullable', 'string', 'max:1000'],
            'check_in_now' => ['nullable', 'boolean'],
        ], [
            'schedule_id.required_without_all' => 'Vui lòng chọn bác sĩ và ngày khám còn lượt tiếp nhận.',
            'doctor_id.required_without' => 'Vui lòng chọn bác sĩ phụ trách.',
            'work_date.required_without' => 'Vui lòng chọn ngày khám.',
            'name.required' => 'Vui lòng nhập họ tên bệnh nhân.',
            'cccd.required' => 'Vui lòng nhập số CCCD 12 chữ số.',
            'cccd.regex' => 'Số CCCD phải gồm đúng 12 chữ số.',
            'phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam (10–11 số, bắt đầu bằng 0).',
            'dob.required' => 'Vui lòng nhập ngày sinh của bệnh nhân.',
            'dob.before' => 'Ngày sinh phải nhỏ hơn ngày hiện tại.',
        ]);

        $validated['check_in_now'] = $request->boolean('check_in_now', true);

        $result = $this->walkInBookingService->createWalkIn($request->user(), $validated);
        $appointment = $result['appointment'];
        $appointmentDate = $appointment->appointment_date
            ? Carbon::parse($appointment->appointment_date)
            : null;

        $statusNotice = $appointment->status === Appointment::STATUS_CHECKED_IN
            ? "Đã tiếp nhận ngay — STT #{$appointment->queue_number}"
            : "Trạng thái Chờ tiếp nhận — STT #{$appointment->queue_number}";

        $message = "Đã tạo lịch vãng lai {$appointment->appointment_code} cho {$appointment->patient?->name} ({$statusNotice}).";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'is_new_patient' => $result['is_new_patient'],
                'data' => $appointment,
            ], 201);
        }

        return redirect()
            ->route('receptionist.checkin.index', [
                'date' => $appointmentDate?->format('Y-m-d'),
                'search' => $appointment->appointment_code,
            ])
            ->with('success', $message);
    }
}
