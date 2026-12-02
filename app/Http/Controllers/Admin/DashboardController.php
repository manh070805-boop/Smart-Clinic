<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\Symptom;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Bảng điều khiển Quản trị viên kèm báo cáo thống kê tổng hợp (UC_A05).
     */
    public function index(): View
    {
        $statusCounts = Appointment::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pending = (int) ($statusCounts[Appointment::STATUS_PENDING] ?? 0);
        $checkedIn = (int) ($statusCounts[Appointment::STATUS_CHECKED_IN] ?? 0);
        $inProgress = (int) ($statusCounts[Appointment::STATUS_IN_PROGRESS] ?? 0);
        $completed = (int) ($statusCounts[Appointment::STATUS_COMPLETED] ?? 0);
        $cancelled = (int) ($statusCounts[Appointment::STATUS_CANCELLED] ?? 0);
        $total = (int) $statusCounts->sum();

        $noShow = Appointment::where('status', Appointment::STATUS_CANCELLED)
            ->where('cancel_reason', 'like', '%Vắng mặt%')
            ->count();

        $affectedByLeave = Appointment::where('is_affected_by_leave', true)
            ->where('status', Appointment::STATUS_PENDING)
            ->count();

        $attendedCount = $checkedIn + $inProgress + $completed;
        $attendanceRate = $total > 0 ? round(($attendedCount / $total) * 100, 1) : 0.0;
        $cancellationRate = $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0;

        $appointmentsBySpecialty = DB::table('appointments')
            ->join('doctors', 'appointments.doctor_id', '=', 'doctors.doctor_id')
            ->selectRaw('doctors.specialty_id, COUNT(*) as total')
            ->groupBy('doctors.specialty_id')
            ->pluck('total', 'specialty_id');

        /** @var \Illuminate\Database\Eloquent\Collection<int, Specialty> $specialties */
        $specialties = Specialty::withCount(['doctors', 'symptoms'])->get();

        $specialtyStats = $specialties->map(fn (Specialty $specialty) => [
            'specialty_name' => $specialty->specialty_name,
            'doctors_count' => $specialty->doctors_count,
            'symptoms_count' => $specialty->symptoms_count,
            'appointments_count' => (int) ($appointmentsBySpecialty[$specialty->specialty_id] ?? 0),
        ]);

        return view('dashboards.admin', [
            'stats' => [
                'total_appointments' => $total,
                'pending' => $pending,
                'checked_in' => $checkedIn,
                'in_progress' => $inProgress,
                'completed' => $completed,
                'cancelled' => $cancelled,
                'no_show' => $noShow,
                'affected_by_leave' => $affectedByLeave,
                'attendance_rate' => $attendanceRate,
                'cancellation_rate' => $cancellationRate,
                'specialties_count' => $specialties->count(),
                'doctors_count' => Doctor::count(),
                'symptoms_count' => Symptom::count(),
                'day_off_schedules_count' => Schedule::where('is_day_off', true)->count(),
            ],
            'specialtyStats' => $specialtyStats,
        ]);
    }
}
