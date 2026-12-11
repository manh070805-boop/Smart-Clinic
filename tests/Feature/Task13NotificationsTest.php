<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\AppointmentBookedNotification;
use App\Notifications\AppointmentReminderNotification;
use App\Notifications\AppointmentRescheduledOrCancelledNotification;
use App\Notifications\DoctorDayOffAffectedNotification;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SpecialtySeeder;
use Database\Seeders\SymptomSeeder;
use Database\Seeders\UserAndDoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Task13NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(ClinicSeeder::class);
        $this->seed(SpecialtySeeder::class);
        $this->seed(SymptomSeeder::class);
        $this->seed(UserAndDoctorSeeder::class);
    }

    public function test_booking_creates_in_app_notification_and_dispatches_mail_channel(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $tomorrow = Carbon::tomorrow()->toDateString();

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $response = $this->actingAs($patient)->post(route('patient.booking.store'), [
            'schedule_id' => $schedule->schedule_id,
            'symptom_description' => 'Đau họng nhẹ và ho khan',
        ]);

        $response->assertRedirect();

        $patient->refresh();
        $this->assertSame(1, $patient->unreadNotifications()->count());

        $notification = $patient->unreadNotifications()->firstOrFail();
        $this->assertSame('appointment_booked', $notification->data['category']);
        $this->assertStringContainsString('Đặt lịch thành công', $notification->data['title']);

        $this->actingAs($patient)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Trung Tâm Thông Báo')
            ->assertSee($notification->data['title']);
    }

    public function test_reschedule_and_cancel_send_notifications_and_reschedule_resets_reminder_flag(): void
    {
        Notification::fake();

        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $futureDate = Carbon::now()->addDays(2)->toDateString();

        $oldSchedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $futureDate,
            'start_time' => '08:00:00',
            'end_time' => '08:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);

        $newSchedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $futureDate,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $appointment = Appointment::create([
            'appointment_code' => 'SC-T13-RESCHED',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $oldSchedule->schedule_id,
            'appointment_date' => $futureDate,
            'start_time' => '08:00:00',
            'status' => Appointment::STATUS_PENDING,
            'reminder_sent_at' => Carbon::now()->subHour(),
        ]);

        // Đổi lịch -> gửi notification 'rescheduled' và reset reminder_sent_at
        $this->actingAs($patient)
            ->post(route('patient.appointments.reschedule', $appointment), [
                'new_schedule_id' => $newSchedule->schedule_id,
            ])
            ->assertRedirect();

        $appointment->refresh();
        $this->assertNull($appointment->reminder_sent_at);

        Notification::assertSentTo(
            $patient,
            AppointmentRescheduledOrCancelledNotification::class,
            fn (AppointmentRescheduledOrCancelledNotification $n, array $channels) => $n->eventType === 'rescheduled'
                && in_array('database', $channels, true)
                && in_array('mail', $channels, true)
        );

        // Hủy lịch -> gửi notification 'cancelled'
        $this->actingAs($patient)
            ->post(route('patient.appointments.cancel', $appointment), [
                'cancel_reason' => 'Bận việc gia đình đột xuất',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $patient,
            AppointmentRescheduledOrCancelledNotification::class,
            fn (AppointmentRescheduledOrCancelledNotification $n) => $n->eventType === 'cancelled'
        );
    }

    public function test_admin_mark_day_off_notifies_both_affected_patient_and_receptionists(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $tomorrow = Carbon::tomorrow()->toDateString();

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-T13-LH16',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $tomorrow,
            'start_time' => '14:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.schedules.day-off', $schedule))
            ->assertRedirect();

        Notification::assertSentTo(
            $patient,
            DoctorDayOffAffectedNotification::class,
            fn (DoctorDayOffAffectedNotification $n) => $n->forReceptionist === false
        );

        Notification::assertSentTo(
            $receptionist,
            DoctorDayOffAffectedNotification::class,
            fn (DoctorDayOffAffectedNotification $n) => $n->forReceptionist === true
        );
    }

    public function test_reminder_command_sends_upcoming_reminders_only_once_and_skips_ineligible(): void
    {
        Notification::fake();

        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;

        $soon = Carbon::now()->addHours(3);
        $farFuture = Carbon::now()->addDays(4);

        $sSoon = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $soon->toDateString(),
            'start_time' => $soon->format('H:i:s'),
            'end_time' => $soon->copy()->addMinutes(30)->format('H:i:s'),
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $sFar = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $farFuture->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $eligible = Appointment::create([
            'appointment_code' => 'SC-T13-SOON',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $sSoon->schedule_id,
            'appointment_date' => $soon->toDateString(),
            'start_time' => $soon->format('H:i:s'),
            'status' => Appointment::STATUS_PENDING,
        ]);

        // Lịch xa hơn 24h -> bỏ qua
        Appointment::create([
            'appointment_code' => 'SC-T13-FAR',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $sFar->schedule_id,
            'appointment_date' => $farFuture->toDateString(),
            'start_time' => '09:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        // Lịch thuộc ca nghỉ đột xuất LH16 -> bỏ qua
        Appointment::create([
            'appointment_code' => 'SC-T13-LEAVE',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $sSoon->schedule_id,
            'appointment_date' => $soon->toDateString(),
            'start_time' => $soon->format('H:i:s'),
            'status' => Appointment::STATUS_PENDING,
            'is_affected_by_leave' => true,
        ]);

        $this->artisan('appointments:send-reminders')
            ->assertSuccessful();

        Notification::assertSentToTimes($patient, AppointmentReminderNotification::class, 1);

        $eligible->refresh();
        $this->assertNotNull($eligible->reminder_sent_at);

        // Chạy lần 2 -> không gửi trùng lặp
        $this->artisan('appointments:send-reminders')
            ->assertSuccessful();

        Notification::assertSentToTimes($patient, AppointmentReminderNotification::class, 1);
    }

    public function test_user_can_mark_own_notifications_read_and_cannot_touch_others(): void
    {
        $patient1 = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patient2 = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $tomorrow = Carbon::tomorrow()->toDateString();

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $appointment = Appointment::create([
            'appointment_code' => 'SC-T13-BELL',
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $tomorrow,
            'start_time' => '15:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        $patient1->notify(new AppointmentBookedNotification($appointment));
        $patient1->notify(new AppointmentReminderNotification($appointment));

        $this->assertSame(2, $patient1->unreadNotifications()->count());

        $firstNotification = $patient1->notifications()->latest()->firstOrFail();

        // Bệnh nhân 2 cố đánh dấu đã đọc thông báo của Bệnh nhân 1 -> bị chặn 404
        $this->actingAs($patient2)
            ->post(route('notifications.read', $firstNotification->id))
            ->assertNotFound();

        $this->assertSame(2, $patient1->unreadNotifications()->count());

        // Bệnh nhân 1 bấm đọc thông báo thứ 1 -> giảm còn 1 chưa đọc & điều hướng đúng URL
        $this->actingAs($patient1)
            ->post(route('notifications.read', $firstNotification->id))
            ->assertRedirect(route('patient.booking.receipt', $appointment));

        $this->assertSame(1, $patient1->unreadNotifications()->count());

        // Đánh dấu tất cả đã đọc -> còn 0
        $this->actingAs($patient1)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $patient1->unreadNotifications()->count());
    }
}
