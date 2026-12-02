<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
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
        $todaySchedules = collect();

        if ($doctor) {
            $counts = Appointment::where('doctor_id', $doctor->doctor_id)
                ->whereDate('appointment_date', $today)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $summary = [
                'total' => (int) $counts->sum(),
                'pending' => (int) ($counts[Appointment::STATUS_PENDING] ?? 0),
                'checked_in' => (int) ($counts[Appointment::STATUS_CHECKED_IN] ?? 0),
                'in_progress' => (int) ($counts[Appointment::STATUS_IN_PROGRESS] ?? 0),
                'completed' => (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0),
                'cancelled' => (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0),
            ];

            $currentInProgress = Appointment::with('patient')
                ->where('doctor_id', $doctor->doctor_id)
                ->whereDate('appointment_date', $today)
                ->where('status', Appointment::STATUS_IN_PROGRESS)
                ->orderBy('queue_number')
                ->first();

            $nextCheckedIn = Appointment::with('patient')
                ->where('doctor_id', $doctor->doctor_id)
                ->whereDate('appointment_date', $today)
                ->where('status', Appointment::STATUS_CHECKED_IN)
                ->orderBy('queue_number')
                ->orderBy('start_time')
                ->first();

            $todaySchedules = Schedule::withCount([
                'appointments as active_appointments_count' => fn ($q) => $q->active(),
            ])
                ->where('doctor_id', $doctor->doctor_id)
                ->whereDate('work_date', $today)
                ->orderBy('start_time')
                ->get();
        }

        return view('dashboards.doctor', [
            'todayLabel' => Carbon::today()->format('d/m/Y'),
            'doctor' => $doctor,
            'summary' => $summary,
            'currentInProgress' => $currentInProgress,
            'nextCheckedIn' => $nextCheckedIn,
            'todaySchedules' => $todaySchedules,
        ]);
    }
}
