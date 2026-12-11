<?php

namespace App\Console\Commands;

use App\Services\AppointmentReminderService;
use Illuminate\Console\Command;

class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'appointments:send-reminders {--hours=24 : Số giờ trước giờ khám cần gửi nhắc lịch}';

    protected $description = 'Gửi thông báo nhắc lịch khám tự động (In-app & Email) cho các lịch hẹn Pending sắp tới';

    public function handle(AppointmentReminderService $reminderService): int
    {
        $hours = (int) $this->option('hours');
        $sent = $reminderService->sendUpcomingReminders($hours);

        $this->info("Đã gửi nhắc lịch tự động cho {$sent} lịch hẹn sắp diễn ra trong {$hours} giờ tới.");

        return self::SUCCESS;
    }
}
