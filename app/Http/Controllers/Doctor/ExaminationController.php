<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\DoctorExaminationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ExaminationController extends Controller
{
    public function __construct(
        private readonly DoctorExaminationService $examinationService
    ) {}

    /**
     * Màn hình Hàng đợi Khám & Chi tiết Triệu chứng của Bác sĩ (UC_D01, UC_D03, PQ05).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:all,checked_in,in_progress,completed,pending,cancelled'],
        ]);

        $selectedDate = array_key_exists('date', $validated)
            ? (string) $validated['date']
            : Carbon::today()->toDateString();

        $search = $validated['search'] ?? '';
        $selectedStatus = $validated['status'] ?? 'all';

        $doctor = $this->examinationService->resolveDoctorProfile($request->user());
        $appointments = $this->examinationService->getQueueAppointments($request->user(), [
            'date' => $selectedDate,
            'search' => $search,
            'status' => $selectedStatus,
        ]);
        $summary = $this->examinationService->getDailySummary(
            $request->user(),
            $selectedDate !== '' ? $selectedDate : Carbon::today()->toDateString()
        );
        $patientHistoryMap = $this->examinationService->getPatientCompletedHistoryMap($appointments);
        $transferSpecialties = $this->examinationService->getTransferOptions($doctor);

        return view('doctor.queue', [
            'doctor' => $doctor,
            'appointments' => $appointments,
            'summary' => $summary,
            'patientHistoryMap' => $patientHistoryMap,
            'transferSpecialties' => $transferSpecialties,
            'selectedDate' => $selectedDate,
            'search' => $search,
            'selectedStatus' => $selectedStatus,
        ]);
    }

    /**
     * Bắt đầu khám bệnh: Checked-in -> In Progress (UC_D02, SC04).
     */
    public function startExam(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $updated = $this->examinationService->startExam($request->user(), $appointment);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã bắt đầu khám bệnh.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->back()
            ->with(
                'success',
                "Đã gọi bệnh nhân {$updated->patient?->name} (Mã phiếu: {$updated->appointment_code}) vào phòng — Trạng thái: Đang khám (In Progress)."
            );
    }

    /**
     * Hoàn tất lượt khám: In Progress -> Completed (UC_D02, SC04).
     */
    public function completeExam(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'examination_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'examination_note.max' => 'Ghi chú kết quả khám không được vượt quá 1000 ký tự.',
        ]);

        $updated = $this->examinationService->completeExam(
            $request->user(),
            $appointment,
            $validated['examination_note'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã hoàn tất lượt khám.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->back()
            ->with(
                'success',
                "Đã hoàn tất lượt khám cho bệnh nhân {$updated->patient?->name} (Mã phiếu: {$updated->appointment_code})."
            );
    }

    /**
     * Phân tuyến / Chuyển bệnh nhân sang chuyên khoa khác khi bệnh nhân chọn nhầm khoa.
     */
    public function transferSpecialty(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'target_specialty_id' => ['required', 'integer', 'exists:specialties,specialty_id'],
            'target_doctor_id' => ['nullable', 'integer', 'exists:doctors,doctor_id'],
            'transfer_reason' => ['required', 'string', 'max:500'],
        ], [
            'target_specialty_id.required' => 'Vui lòng chọn chuyên khoa cần chuyển đến.',
            'target_specialty_id.exists' => 'Chuyên khoa đích không tồn tại.',
            'target_doctor_id.exists' => 'Bác sĩ đích không tồn tại.',
            'transfer_reason.required' => 'Vui lòng nhập lý do chuyển chuyên khoa.',
            'transfer_reason.max' => 'Lý do chuyển chuyên khoa không được vượt quá 500 ký tự.',
        ]);

        $updated = $this->examinationService->transferSpecialty(
            actor: $request->user(),
            appointment: $appointment,
            targetSpecialtyId: (int) $validated['target_specialty_id'],
            targetDoctorId: isset($validated['target_doctor_id']) && $validated['target_doctor_id'] !== ''
                ? (int) $validated['target_doctor_id']
                : null,
            reason: $validated['transfer_reason']
        );

        $targetSpecialtyName = $updated->doctor?->specialty?->specialty_name ?? 'chuyên khoa mới';
        $targetDoctorName = $updated->doctor?->user?->name ?? 'bác sĩ phụ trách';
        $message = "Đã chuyển bệnh nhân {$updated->patient?->name} (Mã phiếu: {$updated->appointment_code}) sang khoa {$targetSpecialtyName} — {$targetDoctorName} (STT mới: #{$updated->queue_number}).";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $updated,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }
}
