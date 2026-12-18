<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Appointment $appointment
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $time = substr((string) $this->appointment->start_time, 0, 5);
        $doctorName = $this->appointment->doctor?->user?->name ?? 'Bác sĩ phụ trách';
        $clinicName = $this->appointment->doctor?->clinic?->clinic_name ?? 'Smart Clinic';

        return (new MailMessage)
            ->subject("[Smart Clinic] Nhắc lịch khám sắp tới — {$this->appointment->appointment_code}")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Bạn có lịch khám sắp diễn ra tại {$clinicName}.")
            ->line("Mã phiếu hẹn: {$this->appointment->appointment_code}")
            ->line("Bác sĩ phụ trách: {$doctorName}")
            ->line("Ngày khám: {$date}".($this->appointment->queue_number ? " — Số thứ tự khám: #{$this->appointment->queue_number}" : " (lúc {$time})"))
            ->action('Mở phiếu hẹn & Mã QR', route('patient.booking.receipt', $this->appointment))
            ->line('Vui lòng mang theo CCCD và xuất trình mã QR tại quầy Lễ tân để làm thủ tục tiếp nhận theo số thứ tự.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $time = substr((string) $this->appointment->start_time, 0, 5);
        $doctorName = $this->appointment->doctor?->user?->name ?? 'Bác sĩ';

        return [
            'category' => 'appointment_reminder',
            'level' => 'info',
            'title' => "Nhắc lịch khám sắp tới ({$this->appointment->appointment_code})",
            'message' => "Đừng quên lịch khám với {$doctorName} lúc {$time} ngày {$date}.",
            'appointment_id' => $this->appointment->appointment_id,
            'appointment_code' => $this->appointment->appointment_code,
            'url' => route('patient.booking.receipt', $this->appointment),
        ];
    }
}
