<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SpecialtySeeder;
use Database\Seeders\SymptomSeeder;
use Database\Seeders\UserAndDoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Task11LifecycleAndDashboardsTest extends TestCase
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

    public function test_doctor_can_record_examination_note_and_patient_and_history_display_it(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $today = Carbon::today()->toDateString();
        $schedule1 = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);

        $appointment1 = Appointment::create([
            'appointment_code' => 'SC-T11-EXAM1',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule1->schedule_id,
            'appointment_date' => $today,
            'start_time' => '09:00:00',
            'queue_number' => 1,
            'status' => Appointment::STATUS_IN_PROGRESS,
            'symptom_description' => 'Đau bụng âm ỉ',
        ]);

        $note = 'Viêm dạ dày nhẹ. Uống thuốc sau ăn và tái khám sau 7 ngày.';

        $this->actingAs($doctorUser)
            ->post(route('doctor.appointments.complete', $appointment1), [
                'examination_note' => $note,
            ])
            ->assertSessionHasNoErrors();

        $appointment1->refresh();
        $this->assertEquals(Appointment::STATUS_COMPLETED, $appointment1->status);
        $this->assertEquals($note, $appointment1->examination_note);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment.exam_completed',
            'target_type' => 'Appointment',
            'target_id' => $appointment1->appointment_id,
            'actor_id' => $doctorUser->id,
        ]);

        // Bệnh nhân xem thấy kết quả khám trên danh sách lịch hẹn và Dashboard
        $this->actingAs($patient)->get(route('patient.appointments.index'))
            ->assertStatus(200)
            ->assertSee($note);

        $this->actingAs($patient)->get(route('patient.dashboard'))
            ->assertStatus(200)
            ->assertSee($note);

        // Lượt khám mới của cùng bệnh nhân có thể thấy lịch sử lượt khám trước trên màn hình Bác sĩ
        $schedule2 = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-T11-EXAM2',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule2->schedule_id,
            'appointment_date' => $today,
            'start_time' => '10:00:00',
            'queue_number' => 2,
            'status' => Appointment::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($doctorUser)->get(route('doctor.queue.index', ['date' => $today]))
            ->assertStatus(200)
            ->assertSee('SC-T11-EXAM1');
    }

    public function test_lh16_affected_appointment_exempts_2_hour_rule_for_reschedule_and_cancel(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 8, 30, 0));

        try {
            $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
            $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
            $doctor = Doctor::firstOrFail();

            $nearSchedule = Schedule::create([
                'doctor_id' => $doctor->doctor_id,
                'clinic_id' => $doctor->clinic_id,
                'work_date' => '2026-12-10',
                'start_time' => '09:30:00', // Chỉ còn 1 giờ (< 2 giờ)
                'end_time' => '10:00:00',
                'max_patients' => 1,
                'status' => Schedule::STATUS_CANCELLED,
                'is_day_off' => true,
            ]);

            $newSchedule = Schedule::create([
                'doctor_id' => $doctor->doctor_id,
                'clinic_id' => $doctor->clinic_id,
                'work_date' => '2026-12-11',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'max_patients' => 1,
                'status' => Schedule::STATUS_AVAILABLE,
                'is_day_off' => false,
            ]);

            $affectedAppointment = Appointment::create([
                'appointment_code' => 'SC-LH16-NEAR',
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->doctor_id,
                'schedule_id' => $nearSchedule->schedule_id,
                'appointment_date' => '2026-12-10',
                'start_time' => '09:30:00',
                'status' => Appointment::STATUS_PENDING,
                'is_affected_by_leave' => true,
                'leave_contacted_at' => Carbon::now(),
                'leave_contacted_by' => $receptionist->id,
                'leave_support_note' => 'Đã gọi hướng dẫn đổi ca',
            ]);

            $this->assertTrue($affectedAppointment->canBeCancelledOrRescheduled());

            // Bệnh nhân đổi lịch thành công dù còn < 2 giờ và các cờ LH16 được reset sạch
            $this->actingAs($patient)
                ->post(route('patient.appointments.reschedule', $affectedAppointment), [
                    'new_schedule_id' => $newSchedule->schedule_id,
                ])
                ->assertSessionHasNoErrors();

            $affectedAppointment->refresh();
            $this->assertEquals($newSchedule->schedule_id, $affectedAppointment->schedule_id);
            $this->assertFalse($affectedAppointment->is_affected_by_leave);
            $this->assertNull($affectedAppointment->leave_contacted_at);
            $this->assertNull($affectedAppointment->leave_contacted_by);
            $this->assertNull($affectedAppointment->leave_support_note);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_receptionist_can_mark_leave_affected_appointment_as_contacted(): void
    {
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();

        $tomorrow = Carbon::tomorrow()->toDateString();
        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_CANCELLED,
            'is_day_off' => true,
        ]);

        $affected = Appointment::create([
            'appointment_code' => 'SC-R04-CONTACT',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $tomorrow,
            'start_time' => '14:00:00',
            'status' => Appointment::STATUS_PENDING,
            'is_affected_by_leave' => true,
        ]);

        // Bệnh nhân không được gọi route này (403)
        $this->actingAs($patient)
            ->post(route('receptionist.appointments.leave-contacted', $affected))
            ->assertStatus(403);

        // Lễ tân đánh dấu đã liên hệ kèm ghi chú
        $this->actingAs($receptionist)
            ->post(route('receptionist.appointments.leave-contacted', $affected), [
                'leave_support_note' => 'Đã gọi điện, bệnh nhân đồng ý tự đổi sang sáng mai.',
            ])
            ->assertRedirect(route('receptionist.checkin.index', ['tab' => 'affected']));

        $affected->refresh();
        $this->assertNotNull($affected->leave_contacted_at);
        $this->assertEquals($receptionist->id, $affected->leave_contacted_by);
        $this->assertEquals('Đã gọi điện, bệnh nhân đồng ý tự đổi sang sáng mai.', $affected->leave_support_note);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment.leave_contacted',
            'target_type' => 'Appointment',
            'target_id' => $affected->appointment_id,
            'actor_id' => $receptionist->id,
        ]);
    }

    public function test_dynamic_dashboards_render_live_stats_for_patient_receptionist_and_doctor(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;

        $today = Carbon::today()->toDateString();
        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-DASH-LIVE1',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $today,
            'start_time' => '15:00:00',
            'queue_number' => 1,
            'status' => Appointment::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($patient)->get(route('patient.dashboard'))
            ->assertStatus(200)
            ->assertSee('SC-DASH-LIVE1')
            ->assertSee('Lịch Hẹn Sắp Tới Gần Nhất');

        $this->actingAs($receptionist)->get(route('receptionist.dashboard'))
            ->assertStatus(200)
            ->assertSee('Nghỉ đột xuất chưa gọi')
            ->assertSee('Chờ Check-in');

        $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertStatus(200)
            ->assertSee('SC-DASH-LIVE1')
            ->assertSee('Thứ tự hàng đợi chờ khám (Theo STT)')
            ->assertSee('STT #1');

        // Phiếu hẹn điện tử hiển thị đúng trạng thái thực tế "Đã tiếp nhận" + STT #1 thay vì hardcoded "Chờ tiếp nhận"
        $this->actingAs($patient)->get(route('patient.booking.receipt', Appointment::where('appointment_code', 'SC-DASH-LIVE1')->firstOrFail()))
            ->assertStatus(200)
            ->assertSee('Đã tiếp nhận (Check-in)')
            ->assertSee('STT #1')
            ->assertDontSee('Chờ tiếp nhận');
    }
}
