<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentBookedNotification extends Notification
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
        $specialtyName = $this->appointment->doctor?->specialty?->specialty_name ?? 'Chuyên khoa';
        $clinicName = $this->appointment->doctor?->clinic?->clinic_name ?? 'Smart Clinic';

        $mail = (new MailMessage)
            ->subject("[Smart Clinic] Xác nhận đặt lịch khám {$this->appointment->appointment_code}")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Lịch khám của bạn tại {$clinicName} đã được xác nhận thành công.")
            ->line("Mã phiếu hẹn: {$this->appointment->appointment_code}")
            ->line("Chuyên khoa: {$specialtyName} — Bác sĩ: {$doctorName}")
            ->line("Ngày khám: {$date}".($this->appointment->queue_number ? " — Số thứ tự khám: #{$this->appointment->queue_number}" : " (lúc {$time})"));

        return $mail
            ->action('Mở phiếu hẹn & Mã QR', route('patient.booking.receipt', $this->appointment))
            ->line('Vui lòng mang theo CCCD và xuất trình mã QR tại quầy Lễ tân để làm thủ tục tiếp nhận.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $time = substr((string) $this->appointment->start_time, 0, 5);
        $doctorName = $this->appointment->doctor?->user?->name ?? 'Bác sĩ';

        $queuePart = $this->appointment->queue_number ? " (STT #{$this->appointment->queue_number})" : " lúc {$time}";

        return [
            'category' => 'appointment_booked',
            'level' => 'success',
            'title' => "Đặt lịch thành công ({$this->appointment->appointment_code})",
            'message' => "Bạn có lịch khám với {$doctorName} ngày {$date}{$queuePart}.",
            'appointment_id' => $this->appointment->appointment_id,
            'appointment_code' => $this->appointment->appointment_code,
            'url' => route('patient.booking.receipt', $this->appointment),
        ];
    }
}
