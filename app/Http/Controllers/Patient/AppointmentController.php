<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentManagementService $managementService
    ) {}

    /**
     * Danh sách lịch sử đặt lịch & quản lý hủy/đổi lịch của bệnh nhân.
     */
    public function index(Request $request): View
    {
        $appointments = $this->managementService->getPatientAppointments($request->user());

        return view('patient.appointments', [
            'appointments' => $appointments,
        ]);
    }

    /**
     * API lấy danh sách khung giờ khả dụng cùng chuyên khoa để đổi lịch.
     */
    public function rescheduleSlots(Request $request, Appointment $appointment): JsonResponse
    {
        $validated = $request->validate([
            'work_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $slots = $this->managementService->getAvailableRescheduleSlots(
            $request->user(),
            $appointment,
            $validated['work_date'] ?? null
        );
        $dayOptions = $this->managementService->getAvailableRescheduleDayOptions(
            $request->user(),
            $appointment,
            $validated['work_date'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $slots,
            'day_options' => $dayOptions,
        ]);
    }

    /**
     * Hủy lịch hẹn (LH07–LH11).
     */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'cancel_reason.required' => 'Vui lòng nhập lý do hủy lịch.',
            'cancel_reason.min' => 'Lý do hủy phải có ít nhất 3 ký tự.',
        ]);

        $updated = $this->managementService->cancel(
            $request->user(),
            $appointment,
            $validated['cancel_reason']
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Hủy lịch hẹn thành công.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('patient.appointments.index')
            ->with('success', "Đã hủy lịch hẹn {$updated->appointment_code} và giải phóng khung giờ thành công.");
    }

    /**
     * Đổi lịch hẹn sang khung giờ mới cùng chuyên khoa (LH12–LH14).
     */
    public function reschedule(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'new_schedule_id' => ['nullable', 'required_without_all:new_doctor_id,new_work_date', 'integer', 'exists:schedules,schedule_id'],
            'new_doctor_id' => ['nullable', 'required_without:new_schedule_id', 'integer', 'exists:doctors,doctor_id'],
            'new_work_date' => ['nullable', 'required_without:new_schedule_id', 'date_format:Y-m-d'],
        ], [
            'new_schedule_id.required_without_all' => 'Vui lòng chọn ngày khám và bác sĩ mới.',
            'new_schedule_id.exists' => 'Lịch khám mới không tồn tại.',
            'new_doctor_id.required_without' => 'Vui lòng chọn bác sĩ mới.',
            'new_work_date.required_without' => 'Vui lòng chọn ngày khám mới.',
        ]);

        if (! empty($validated['new_doctor_id']) && ! empty($validated['new_work_date']) && empty($validated['new_schedule_id'])) {
            $updated = $this->managementService->rescheduleByDoctorAndDate(
                $request->user(),
                $appointment,
                (int) $validated['new_doctor_id'],
                (string) $validated['new_work_date']
            );
        } else {
            $updated = $this->managementService->reschedule(
                $request->user(),
                $appointment,
                (int) $validated['new_schedule_id']
            );
        }

        $queueSuffix = $updated->queue_number ? " (STT mới: #{$updated->queue_number})" : '';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đổi lịch hẹn thành công.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('patient.appointments.index')
            ->with('success', "Đã đổi lịch hẹn {$updated->appointment_code} sang ngày {$updated->appointment_date?->format('d/m/Y')}{$queueSuffix} thành công.");
    }
}
