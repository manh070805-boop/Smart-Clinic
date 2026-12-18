<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DoctorDayOffAffectedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly bool $forReceptionist = false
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
        $patientName = $this->appointment->patient?->name ?? 'Bệnh nhân';

        if ($this->forReceptionist) {
            return (new MailMessage)
                ->subject("[Smart Clinic - LH16] Cần liên hệ hỗ trợ ca nghỉ đột xuất {$this->appointment->appointment_code}")
                ->greeting("Xin chào {$notifiable->name},")
                ->line("Bác sĩ {$doctorName} vừa có ca nghỉ đột xuất lúc {$time} ngày {$date}.")
                ->line("Phiếu hẹn bị ảnh hưởng: {$this->appointment->appointment_code} — Bệnh nhân: {$patientName}.")
                ->action('Mở danh sách cần hỗ trợ (LH16)', route('receptionist.checkin.index', ['tab' => 'affected']))
                ->line('Vui lòng liên hệ bệnh nhân để hỗ trợ đổi lịch hoặc hủy lịch.');
        }

        return (new MailMessage)
            ->subject("[Smart Clinic - Khẩn] Bác sĩ nghỉ đột xuất — Phiếu {$this->appointment->appointment_code}")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Rất tiếc, lịch khám ngày {$date} với {$doctorName} vừa được đóng do bác sĩ nghỉ đột xuất (LH16).")
            ->line('Bạn có thể chủ động đổi sang ngày/bác sĩ khác cùng chuyên khoa hoặc hủy lịch ngay lập tức.')
            ->action('Đổi / Hủy lịch hẹn ngay', route('patient.appointments.index'))
            ->line('Lễ tân Smart Clinic cũng sẽ sớm liên hệ hỗ trợ bạn nếu cần.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $date = $this->appointment->appointment_date?->format('d/m/Y') ?? '';
        $time = substr((string) $this->appointment->start_time, 0, 5);
        $doctorName = $this->appointment->doctor?->user?->name ?? 'Bác sĩ';

        if ($this->forReceptionist) {
            $patientName = $this->appointment->patient?->name ?? 'Bệnh nhân';

            return [
                'category' => 'day_off_affected_receptionist',
                'level' => 'danger',
                'title' => "Nghỉ đột xuất (LH16): {$this->appointment->appointment_code}",
                'message' => "Cần gọi hỗ trợ {$patientName} do {$doctorName} nghỉ đột xuất ca {$time} ngày {$date}.",
                'appointment_id' => $this->appointment->appointment_id,
                'appointment_code' => $this->appointment->appointment_code,
                'url' => route('receptionist.checkin.index', ['tab' => 'affected']),
            ];
        }

        return [
            'category' => 'day_off_affected_patient',
            'level' => 'danger',
            'title' => "Bác sĩ nghỉ đột xuất ({$this->appointment->appointment_code})",
            'message' => "Lịch khám ngày {$date} với {$doctorName} đã đóng do bác sĩ nghỉ đột xuất. Vui lòng đổi ngày/bác sĩ hoặc hủy lịch.",
            'appointment_id' => $this->appointment->appointment_id,
            'appointment_code' => $this->appointment->appointment_code,
            'url' => route('patient.appointments.index'),
        ];
    }
}
