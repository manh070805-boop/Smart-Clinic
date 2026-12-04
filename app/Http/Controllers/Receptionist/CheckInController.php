<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\ReceptionistCheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function __construct(
        private readonly ReceptionistCheckInService $checkInService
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

        return view('receptionist.check-in', [
            'appointments' => $appointments,
            'affectedAppointments' => $affectedAppointments,
            'summary' => $summary,
            'doctors' => $doctors,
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
                    'appointment_date' => $appointment->appointment_date?->format('d/m/Y'),
                    'start_time' => substr((string) $appointment->start_time, 0, 5),
                ],
            ]);
        }

        return redirect()
            ->route('receptionist.checkin.index', [
                'date' => $appointment->appointment_date?->format('Y-m-d'),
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
}
