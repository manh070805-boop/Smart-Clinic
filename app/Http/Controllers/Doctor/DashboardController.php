<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Services\DoctorExaminationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DoctorExaminationService $examinationService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $doctor = $user->doctor?->loadMissing(['specialty', 'clinic']);
        $today = Carbon::today()->toDateString();

        $summary = [
            'total' => 0,
            'pending' => 0,
            'checked_in' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];
        $currentInProgress = null;
        $nextCheckedIn = null;
        $upcomingWaiting = collect();
        $todaySchedules = collect();
        $todayQueue = collect();
        $transferSpecialties = [];
        $modalPayloads = [];

        if ($doctor) {
            $counts = Appointment::where('doctor_id', $doctor->doctor_id)
                ->whereDate('appointment_date', $today)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $activeInProgressCount = Appointment::where('doctor_id', $doctor->doctor_id)
                ->where('status', Appointment::STATUS_IN_PROGRESS)
                ->count();

            $summary = [
                'total' => (int) $counts->sum(),
                'pending' => (int) ($counts[Appointment::STATUS_PENDING] ?? 0),
                'checked_in' => (int) ($counts[Appointment::STATUS_CHECKED_IN] ?? 0),
                'in_progress' => $activeInProgressCount,
                'completed' => (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0),
                'cancelled' => (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0),
            ];

            $appointmentRelations = [
                'patient',
                'transferredFromDoctor.user',
                'transferredFromDoctor.specialty',
            ];

            $currentInProgress = Appointment::with($appointmentRelations)
                ->where('doctor_id', $doctor->doctor_id)
                ->where('status', Appointment::STATUS_IN_PROGRESS)
                ->orderByRaw('CASE WHEN DATE(appointment_date) = ? THEN 0 ELSE 1 END', [$today])
                ->orderByDesc('exam_started_at')
                ->orderByDesc('updated_at')
                ->orderByRaw('CASE WHEN queue_number IS NULL THEN 1 ELSE 0 END')
                ->orderBy('queue_number')
                ->first();

            // Sắp xếp bệnh nhân đã tiếp nhận thuần theo thứ tự bốc số (STT tăng dần, không ưu tiên theo giờ hẹn)
            $upcomingWaiting = Appointment::with($appointmentRelations)
                ->where('doctor_id', $doctor->doctor_id)
                ->whereDate('appointment_date', '>=', $today)
                ->where('status', Appointment::STATUS_CHECKED_IN)
                ->orderBy('appointment_date')
                ->orderByRaw('CASE WHEN queue_number IS NULL THEN 1 ELSE 0 END')
                ->orderBy('queue_number')
                ->orderBy('appointment_id')
                ->limit(6)
                ->get();

            $nextCheckedIn = $upcomingWaiting->first();

            $todaySchedules = Schedule::withCount([
                'appointments as active_appointments_count' => fn ($q) => $q->active(),
            ])
                ->where('doctor_id', $doctor->doctor_id)
                ->whereDate('work_date', $today)
                ->orderBy('start_time')
                ->get();

            $todayQueue = Appointment::with($appointmentRelations)
                ->where('doctor_id', $doctor->doctor_id)
                ->where(function ($query) use ($today) {
                    $query->where('status', Appointment::STATUS_IN_PROGRESS)
                        ->orWhere(function ($q) use ($today) {
                            $q->whereDate('appointment_date', '>=', $today)
                                ->whereIn('status', [
                                    Appointment::STATUS_CHECKED_IN,
                                    Appointment::STATUS_PENDING,
                                ]);
                        })
                        ->orWhere(function ($q) use ($today) {
                            $q->whereDate('appointment_date', $today)
                                ->where('status', Appointment::STATUS_COMPLETED);
                        });
                })
                ->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'checked_in' THEN 2 WHEN 'pending' THEN 3 ELSE 4 END")
                ->orderBy('appointment_date')
                ->orderByRaw('CASE WHEN queue_number IS NULL THEN 1 ELSE 0 END')
                ->orderBy('queue_number')
                ->orderBy('appointment_id')
                ->limit(8)
                ->get();

            $visibleAppointments = collect([$currentInProgress, $nextCheckedIn])
                ->merge($upcomingWaiting)
                ->merge($todayQueue)
                ->filter()
                ->unique('appointment_id')
                ->values();

            $patientHistoryMap = $this->examinationService->getPatientCompletedHistoryMap($visibleAppointments);
            $transferSpecialties = $this->examinationService->getTransferOptions($doctor);

            foreach ($visibleAppointments as $visibleAppointment) {
                $modalPayloads[$visibleAppointment->appointment_id] = $this->examinationService->buildAppointmentModalPayload(
                    $visibleAppointment,
                    $patientHistoryMap
                );
            }
        }

        return view('dashboards.doctor', [
            'todayDate' => $today,
            'todayLabel' => Carbon::today()->format('d/m/Y'),
            'serverNowMs' => Carbon::now()->getTimestampMs(),
            'doctor' => $doctor,
            'summary' => $summary,
            'currentInProgress' => $currentInProgress,
            'nextCheckedIn' => $nextCheckedIn,
            'upcomingWaiting' => $upcomingWaiting,
            'todaySchedules' => $todaySchedules,
            'todayQueue' => $todayQueue,
            'transferSpecialties' => $transferSpecialties,
            'modalPayloads' => $modalPayloads,
        ]);
    }
}
