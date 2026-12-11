<?php

namespace App\Services;

use App\Models\Appointment;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Support\Carbon;

class AppointmentReminderService
{
    /**
     * Gửi thông báo nhắc lịch cho các cuộc hẹn Pending sắp diễn ra trong $hoursAhead giờ tới (chống gửi trùng).
     */
    public function sendUpcomingReminders(int $hoursAhead = 24): int
    {
        $hoursAhead = max(1, min(168, $hoursAhead));
        $now = Carbon::now();
        $until = $now->copy()->addHours($hoursAhead);

        $candidates = Appointment::with(['patient', 'doctor.user', 'doctor.clinic'])
            ->where('status', Appointment::STATUS_PENDING)
            ->where('is_affected_by_leave', false)
            ->whereNull('reminder_sent_at')
            ->whereDate('appointment_date', '>=', $now->toDateString())
            ->whereDate('appointment_date', '<=', $until->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        $sentCount = 0;

        foreach ($candidates as $appointment) {
            if (! $appointment->appointment_date || ! $appointment->patient) {
                continue;
            }

            $startAt = Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->start_time);
            if (! $startAt->greaterThan($now) || $startAt->greaterThan($until)) {
                continue;
            }

            // Đánh dấu nguyên tử để chống gửi trùng khi nhiều worker chạy song song
            $claimed = Appointment::where('appointment_id', $appointment->appointment_id)
                ->whereNull('reminder_sent_at')
                ->update(['reminder_sent_at' => $now]);

            if ($claimed === 1) {
                NotificationDispatcher::send(
                    $appointment->patient,
                    new AppointmentReminderNotification($appointment)
                );
                $sentCount++;
            }
        }

        return $sentCount;
    }
}
