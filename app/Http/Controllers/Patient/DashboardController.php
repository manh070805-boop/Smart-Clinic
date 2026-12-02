<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $request->user();
        $today = Carbon::today()->toDateString();

        $counts = Appointment::where('patient_id', $patient->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $upcomingAppointment = Appointment::with(['doctor.user', 'doctor.specialty', 'doctor.clinic'])
            ->where('patient_id', $patient->id)
            ->active()
            ->whereDate('appointment_date', '>=', $today)
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->first();

        $affectedByLeaveCount = Appointment::where('patient_id', $patient->id)
            ->where('status', Appointment::STATUS_PENDING)
            ->where('is_affected_by_leave', true)
            ->count();

        $latestCompleted = Appointment::with(['doctor.user', 'doctor.specialty'])
            ->where('patient_id', $patient->id)
            ->where('status', Appointment::STATUS_COMPLETED)
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->first();

        return view('dashboards.patient', [
            'stats' => [
                'total' => (int) $counts->sum(),
                'active' => (int) (($counts[Appointment::STATUS_PENDING] ?? 0)
                    + ($counts[Appointment::STATUS_CHECKED_IN] ?? 0)
                    + ($counts[Appointment::STATUS_IN_PROGRESS] ?? 0)),
                'completed' => (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0),
                'cancelled' => (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0),
                'affected_by_leave' => $affectedByLeaveCount,
            ],
            'upcomingAppointment' => $upcomingAppointment,
            'latestCompleted' => $latestCompleted,
        ]);
    }
}
