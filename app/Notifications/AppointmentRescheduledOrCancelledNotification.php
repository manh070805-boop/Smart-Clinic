<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRescheduledOrCancelledNotification extends Notification
{
    use Queueable;

    /**
     * @param  'cancelled'|'rescheduled'  $eventType
     */
    public function __construct(
        public readonly Appointment $appointment,
        public readonly string $eventType,
        public readonly ?string $detail = null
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

        if ($this->eventType === 'cancelled') {
            $mail = (new MailMessage)
                ->subject("[Smart Clinic] Xác nhận hủy lịch hẹn {$this->appointment->appointment_code}")
                ->greeting("Xin chào {$notifiable->name},")
                ->line("Lịch hẹn {$this->appointment->appointment_code} (lúc {$time} ngày {$date} với {$doctorName}) đã được hủy thành công.");

            if ($this->detail) {
                $mail->line("Lý do hủy: {$this->detail}");
            }

            return $mail
                ->action('Đặt lịch khám mới', route('patient.booking'))
                ->line('Cảm ơn bạn đã sử dụng dịch vụ của Smart Clinic.');
        }

        return (new MailMessage)
            ->subject("[Smart Clinic] Xác nhận đổi lịch hẹn {$this->appointment->appointment_code}")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Lịch hẹn {$this->appointment->appointment_code} của bạn đã được cập nhật sang lịch khám mới.")
            ->line("Bác sĩ phụ trách: {$doctorName}")
            ->line("Ngày khám mới: {$date}".($this->appointment->queue_number ? " — Số thứ tự mới: #{$this->appointment->queue_number}" : " (lúc {$time})"))
            ->action('Xem phiếu hẹn & Mã QR mới', route('patient.booking.receipt', $this->appointment))
            ->line('Vui lòng mang theo CCCD và xuất trình mã QR tại quầy Lễ tân để làm thủ tục tiếp nhận theo số thứ tự.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $time = substr((string) $this->appointment->start_time, 0, 5);

        if ($this->eventType === 'cancelled') {
            return [
                'category' => 'appointment_cancelled',
                'level' => 'warning',
                'title' => "Đã hủy lịch hẹn ({$this->appointment->appointment_code})",
                'message' => $this->detail
                    ? "Lịch khám lúc {$time} ngày {$date} đã hủy. Lý do: {$this->detail}."
                    : "Lịch khám lúc {$time} ngày {$date} đã được hủy.",
                'appointment_id' => $this->appointment->appointment_id,
                'appointment_code' => $this->appointment->appointment_code,
                'url' => route('patient.appointments.index'),
            ];
        }

        return [
            'category' => 'appointment_rescheduled',
            'level' => 'info',
            'title' => "Đổi lịch thành công ({$this->appointment->appointment_code})",
            'message' => "Lịch khám đã chuyển sang {$time} ngày {$date}.",
            'appointment_id' => $this->appointment->appointment_id,
            'appointment_code' => $this->appointment->appointment_code,
            'url' => route('patient.booking.receipt', $this->appointment),
        ];
    }
}
