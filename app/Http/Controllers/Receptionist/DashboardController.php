<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\ReceptionistCheckInService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReceptionistCheckInService $checkInService
    ) {}

    public function index(): View
    {
        $today = Carbon::today()->toDateString();
        $summary = $this->checkInService->getDailySummary($today);

        $cutoffTime = Carbon::now()->subMinutes(15)->format('H:i:s');
        $noShowEligibleCount = Appointment::where('status', Appointment::STATUS_PENDING)
            ->where(function ($query) use ($today, $cutoffTime) {
                $query->whereDate('appointment_date', '<', $today)
                    ->orWhere(function ($todayQuery) use ($today, $cutoffTime) {
                        $todayQuery->whereDate('appointment_date', $today)
                            ->where('start_time', '<=', $cutoffTime);
                    });
            })
            ->count();

        $uncontactedLeaveCount = Appointment::where('is_affected_by_leave', true)
            ->where('status', Appointment::STATUS_PENDING)
            ->whereNull('leave_contacted_at')
            ->count();

        return view('dashboards.receptionist', [
            'todayLabel' => Carbon::today()->format('d/m/Y'),
            'summary' => $summary,
            'noShowEligibleCount' => $noShowEligibleCount,
            'uncontactedLeaveCount' => $uncontactedLeaveCount,
        ]);
    }
}
