<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentTransferredNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly string $fromSpecialtyName,
        public readonly string $fromDoctorName,
        public readonly string $toSpecialtyName,
        public readonly string $toDoctorName,
        public readonly string $reason,
        public readonly bool $forTargetDoctor = false
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->forTargetDoctor ? ['database'] : ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $time = substr((string) $this->appointment->start_time, 0, 5);
        $queue = $this->appointment->queue_number ? "#{$this->appointment->queue_number}" : 'Chưa cấp';

        return (new MailMessage)
            ->subject("[Smart Clinic] Chuyển chuyên khoa phiếu hẹn {$this->appointment->appointment_code}")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Bác sĩ {$this->fromDoctorName} ({$this->fromSpecialtyName}) đã chuyển phiếu hẹn {$this->appointment->appointment_code} của bạn sang chuyên khoa phù hợp hơn.")
            ->line("Chuyên khoa mới: {$this->toSpecialtyName} — Bác sĩ phụ trách: {$this->toDoctorName}")
            ->line("Lịch khám: {$time} ngày {$date} • Số thứ tự hàng đợi mới: {$queue}")
            ->line("Lý do chuyển khoa: {$this->reason}")
            ->action('Xem chi tiết phiếu hẹn', route('patient.booking.receipt', $this->appointment))
            ->line('Vui lòng di chuyển tới phòng khám thuộc chuyên khoa mới và chờ gọi theo số thứ tự.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $dateParam = $this->appointment->appointment_date?->format('Y-m-d');
        $queue = $this->appointment->queue_number ? "#{$this->appointment->queue_number}" : '';

        if ($this->forTargetDoctor) {
            return [
                'category' => 'appointment_transferred',
                'level' => 'info',
                'title' => "Tiếp nhận bệnh nhân chuyển khoa ({$this->appointment->appointment_code})",
                'message' => "{$this->fromDoctorName} ({$this->fromSpecialtyName}) đã chuyển bệnh nhân {$this->appointment->patient?->name} sang khoa {$this->toSpecialtyName} (STT {$queue}, ngày {$date}). Lý do: {$this->reason}",
                'appointment_id' => $this->appointment->appointment_id,
                'appointment_code' => $this->appointment->appointment_code,
                'url' => route('doctor.queue.index', ['date' => $dateParam, 'search' => $this->appointment->appointment_code]),
            ];
        }

        return [
            'category' => 'appointment_transferred',
            'level' => 'info',
            'title' => "Phiếu hẹn {$this->appointment->appointment_code} đã được chuyển chuyên khoa",
            'message' => "Chuyển từ {$this->fromSpecialtyName} sang {$this->toSpecialtyName} ({$this->toDoctorName}, STT {$queue}). Lý do: {$this->reason}",
            'appointment_id' => $this->appointment->appointment_id,
            'appointment_code' => $this->appointment->appointment_code,
            'url' => route('patient.booking.receipt', $this->appointment),
        ];
    }
}
