<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SpecialtySeeder;
use Database\Seeders\UserAndDoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(ClinicSeeder::class);
        $this->seed(SpecialtySeeder::class);
        $this->seed(UserAndDoctorSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createSchedule(
        Doctor $doctor,
        string $workDate,
        string $startTime = '09:00:00',
        string $endTime = '09:30:00',
        string $status = Schedule::STATUS_FULL,
        bool $isDayOff = false
    ): Schedule {
        return Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $workDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'max_patients' => 1,
            'status' => $status,
            'is_day_off' => $isDayOff,
        ]);
    }

    private function createAppointment(
        User $patient,
        Doctor $doctor,
        Schedule $schedule,
        string $status = Appointment::STATUS_PENDING,
        string $code = 'SC-PQ-0001'
    ): Appointment {
        return Appointment::create([
            'appointment_code' => $code,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => Carbon::parse($schedule->work_date)->format('Y-m-d'),
            'start_time' => $schedule->start_time,
            'status' => $status,
            'symptom_description' => 'Đau đầu, chóng mặt',
        ]);
    }

    /**
     * PQ01: Bệnh nhân A xem lịch hẹn và phiếu hẹn của chính mình -> Cho phép.
     */
    public function test_pq01_patient_can_view_own_appointment_and_receipt(): void
    {
        $patientA = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();

        $schedule = $this->createSchedule($doctor, $tomorrow, '08:00:00', '08:30:00');
        $appointmentA = $this->createAppointment($patientA, $doctor, $schedule, Appointment::STATUS_PENDING, 'SC-PQ01-0001');

        $this->actingAs($patientA)
            ->get(route('patient.appointments.index'))
            ->assertOk()
            ->assertSee('SC-PQ01-0001');

        $this->actingAs($patientA)
            ->get(route('patient.booking.receipt', $appointmentA))
            ->assertOk()
            ->assertSee('SC-PQ01-0001');
    }

    /**
     * PQ02: Bệnh nhân A cố tình đổi mã lịch để xem, hủy hoặc đổi lịch của Bệnh nhân B -> Từ chối (403).
     */
    public function test_pq02_patient_cannot_access_or_mutate_another_patients_appointment(): void
    {
        $patientA = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patientB = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();

        $scheduleB = $this->createSchedule($doctor, $tomorrow, '09:00:00', '09:30:00');
        $newSlot = $this->createSchedule($doctor, $tomorrow, '10:00:00', '10:30:00', Schedule::STATUS_AVAILABLE);
        $appointmentB = $this->createAppointment($patientB, $doctor, $scheduleB, Appointment::STATUS_PENDING, 'SC-PQ02-0002');

        $this->actingAs($patientA)
            ->get(route('patient.booking.receipt', $appointmentB))
            ->assertForbidden();

        $this->actingAs($patientA)
            ->post(route('patient.appointments.cancel', $appointmentB), [
                'cancel_reason' => 'Hủy trái phép',
            ])
            ->assertForbidden();

        $this->actingAs($patientA)
            ->post(route('patient.appointments.reschedule', $appointmentB), [
                'new_schedule_id' => $newSlot->schedule_id,
            ])
            ->assertForbidden();

        $appointmentB->refresh();
        $this->assertEquals(Appointment::STATUS_PENDING, $appointmentB->status);
        $this->assertEquals($scheduleB->schedule_id, $appointmentB->schedule_id);
    }

    /**
     * PQ03: Bệnh nhân không thể sửa hồ sơ người khác (profile update chỉ tác động user đang đăng nhập, bỏ qua id giả mạo).
     */
    public function test_pq03_patient_profile_update_cannot_modify_another_user(): void
    {
        $patientA = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patientB = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $originalNameB = $patientB->name;

        $this->actingAs($patientA)
            ->patch(route('profile.update'), [
                'id' => $patientB->id,
                'name' => 'Tên Đã Cập Nhật Cho A',
                'email' => $patientA->email,
                'phone' => $patientA->phone,
                'cccd' => $patientA->cccd,
                'dob' => '1995-05-15',
            ])
            ->assertRedirect(route('profile.edit'));

        $patientA->refresh();
        $patientB->refresh();

        $this->assertEquals('Tên Đã Cập Nhật Cho A', $patientA->name);
        $this->assertEquals($originalNameB, $patientB->name);
    }

    /**
     * PQ04: Bệnh nhân hủy lịch sau khi đã tiếp nhận (Checked-in) -> Từ chối.
     */
    public function test_pq04_patient_cannot_cancel_checked_in_appointment(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 06:00:00', 'Asia/Ho_Chi_Minh'));

        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $schedule = $this->createSchedule($doctor, '2026-12-10', '10:00:00', '10:30:00');
        $appointment = $this->createAppointment($patient, $doctor, $schedule, Appointment::STATUS_CHECKED_IN, 'SC-PQ04-0001');

        $this->actingAs($patient)
            ->post(route('patient.appointments.cancel', $appointment), [
                'cancel_reason' => 'Muốn hủy sau check-in',
            ])
            ->assertSessionHasErrors('appointment');

        $appointment->refresh();
        $this->assertEquals(Appointment::STATUS_CHECKED_IN, $appointment->status);
    }

    /**
     * PQ05: Bác sĩ chỉ xem được lượt khám được phân công cho mình và cập nhật đúng tiến trình.
     */
    public function test_pq05_doctor_can_view_and_progress_own_assigned_appointment(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:30:00', 'Asia/Ho_Chi_Minh'));

        $doctors = Doctor::with('user')->take(2)->get();
        $doctorA = $doctors[0];
        $doctorB = $doctors[1];
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $scheduleA = $this->createSchedule($doctorA, '2026-12-10', '09:00:00', '09:30:00');
        $scheduleB = $this->createSchedule($doctorB, '2026-12-10', '09:30:00', '10:00:00');

        $appointmentA = $this->createAppointment($patient, $doctorA, $scheduleA, Appointment::STATUS_CHECKED_IN, 'SC-PQ05-DOC-A');
        $this->createAppointment($patient, $doctorB, $scheduleB, Appointment::STATUS_CHECKED_IN, 'SC-PQ05-DOC-B');

        $this->actingAs($doctorA->user)
            ->get(route('doctor.queue.index', ['work_date' => '2026-12-10']))
            ->assertOk()
            ->assertSee('SC-PQ05-DOC-A')
            ->assertDontSee('SC-PQ05-DOC-B');

        $this->actingAs($doctorA->user)
            ->post(route('doctor.appointments.start', $appointmentA))
            ->assertRedirect();

        $appointmentA->refresh();
        $this->assertEquals(Appointment::STATUS_IN_PROGRESS, $appointmentA->status);
    }

    /**
     * PQ06: Bác sĩ A không thể bắt đầu hoặc hoàn tất lượt khám của Bác sĩ B -> Từ chối (403).
     */
    public function test_pq06_doctor_cannot_update_another_doctors_appointment(): void
    {
        $doctors = Doctor::with('user')->take(2)->get();
        $doctorA = $doctors[0];
        $doctorB = $doctors[1];
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $scheduleB = $this->createSchedule($doctorB, '2026-12-10', '09:00:00', '09:30:00');
        $appointmentCheckedIn = $this->createAppointment($patient, $doctorB, $scheduleB, Appointment::STATUS_CHECKED_IN, 'SC-PQ06-0001');

        $this->actingAs($doctorA->user)
            ->post(route('doctor.appointments.start', $appointmentCheckedIn))
            ->assertForbidden();

        $scheduleB2 = $this->createSchedule($doctorB, '2026-12-10', '09:30:00', '10:00:00');
        $appointmentInProgress = $this->createAppointment($patient, $doctorB, $scheduleB2, Appointment::STATUS_IN_PROGRESS, 'SC-PQ06-0002');

        $this->actingAs($doctorA->user)
            ->post(route('doctor.appointments.complete', $appointmentInProgress), [
                'examination_note' => 'Ghi đè trái phép',
            ])
            ->assertForbidden();

        $this->assertEquals(Appointment::STATUS_CHECKED_IN, $appointmentCheckedIn->fresh()->status);
        $this->assertEquals(Appointment::STATUS_IN_PROGRESS, $appointmentInProgress->fresh()->status);
    }

    /**
     * PQ07 & PQ08: Lễ tân xác nhận đến (Check-in) được phép, nhưng gửi yêu cầu hoàn tất khám thay Bác sĩ bị từ chối (403).
     */
    public function test_pq07_and_pq08_receptionist_can_check_in_but_cannot_complete_exam(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:45:00', 'Asia/Ho_Chi_Minh'));

        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();

        $schedule = $this->createSchedule($doctor, '2026-12-10', '09:00:00', '09:30:00');
        $appointment = $this->createAppointment($patient, $doctor, $schedule, Appointment::STATUS_PENDING, 'SC-PQ07-0001');

        // PQ07: Lễ tân tiếp nhận hợp lệ
        $this->actingAs($receptionist)
            ->post(route('receptionist.appointments.check-in', $appointment))
            ->assertRedirect();

        $appointment->refresh();
        $this->assertEquals(Appointment::STATUS_CHECKED_IN, $appointment->status);
        $this->assertNotNull($appointment->queue_number);

        // PQ08: Lễ tân gọi endpoint bắt đầu/hoàn tất khám của Bác sĩ -> 403
        $this->actingAs($receptionist)
            ->post(route('doctor.appointments.start', $appointment))
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->post(route('doctor.appointments.complete', $appointment))
            ->assertForbidden();
    }

    /**
     * PQ09 & PQ10: Bệnh nhân bị chặn truy cập quản trị; Quản trị viên được phép quản lý chuyên khoa.
     */
    public function test_pq09_and_pq10_only_admin_can_manage_users_and_specialties(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();

        // PQ09: Bệnh nhân truy cập quản lý tài khoản & chuyên khoa -> 403
        $this->actingAs($patient)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($patient)
            ->post(route('admin.catalog.specialties.store'), [
                'specialty_name' => 'Tim mạch Test',
                'description' => 'Không được phép',
            ])
            ->assertForbidden();

        // PQ10: Admin tạo chuyên khoa -> Cho phép
        $this->actingAs($admin)
            ->post(route('admin.catalog.specialties.store'), [
                'specialty_name' => 'Tim mạch Test',
                'description' => 'Chuyên khoa Tim mạch',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('specialties', [
            'specialty_name' => 'Tim mạch Test',
        ]);
    }

    /**
     * PQ11 & PQ12: Khách chưa đăng nhập bị chặn truy cập dữ liệu cá nhân; Admin không thể vượt quyền làm thao tác của Lễ tân/Bác sĩ.
     */
    public function test_pq11_and_pq12_guests_and_cross_role_server_calls_are_blocked(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $schedule = $this->createSchedule($doctor, '2026-12-10', '09:00:00', '09:30:00');
        $appointment = $this->createAppointment($patient, $doctor, $schedule, Appointment::STATUS_PENDING, 'SC-PQ12-0001');

        // PQ11: Khách chưa đăng nhập
        $this->get(route('patient.appointments.index'))->assertRedirect('/login');
        $this->get(route('profile.edit'))->assertRedirect('/login');
        $this->get(route('admin.audit-logs.index'))->assertRedirect('/login');

        // PQ12: Gọi trực tiếp endpoint máy chủ sai vai trò (Admin gọi check-in của Lễ tân hoặc startExam của Bác sĩ)
        $this->actingAs($admin)
            ->post(route('receptionist.appointments.check-in', $appointment))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('doctor.appointments.start', $appointment))
            ->assertForbidden();

        $this->actingAs($doctor->user)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    /**
     * PQ13: Bệnh nhân không thể xem/sửa bản khai triệu chứng hoặc đặt lịch mạo danh patient_id của người khác.
     */
    public function test_pq13_patient_cannot_tamper_with_another_patients_symptom_record_or_booking(): void
    {
        $patientA = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patientB = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $patientB->update([
            'cccd' => '038204008813',
            'phone' => '0912348813',
            'dob' => '1997-04-12',
        ]);

        $doctor = Doctor::firstOrFail();
        $schedule = $this->createSchedule($doctor, '2026-12-22', '09:00:00', '09:30:00', Schedule::STATUS_AVAILABLE, false);

        $appointmentB = Appointment::create([
            'appointment_code' => 'SC-PQ13-0001',
            'patient_id' => $patientB->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => '2026-12-22',
            'start_time' => '09:00:00',
            'status' => Appointment::STATUS_PENDING,
            'symptom_description' => 'Triệu chứng riêng tư của Bệnh nhân B',
        ]);

        // Bệnh nhân A không xem được phiếu chứa mô tả triệu chứng của Bệnh nhân B
        $this->actingAs($patientA)
            ->get(route('patient.booking.receipt', $appointmentB))
            ->assertForbidden();

        // Kể cả cố chèn patient_id của B khi gửi đặt lịch, server vẫn chỉ gắn với chính auth()->user() (A)
        $otherSchedule = $this->createSchedule($doctor, '2026-12-23', '10:00:00', '10:30:00', Schedule::STATUS_AVAILABLE, false);
        $this->actingAs($patientA)
            ->post(route('patient.booking.store'), [
                'patient_id' => $patientB->id,
                'schedule_id' => $otherSchedule->schedule_id,
                'symptom_description' => 'Đau đầu nhẹ',
            ])
            ->assertRedirect();

        $created = Appointment::where('schedule_id', $otherSchedule->schedule_id)->firstOrFail();
        $this->assertSame($patientA->id, $created->patient_id);
        $this->assertSame('Triệu chứng riêng tư của Bệnh nhân B', $appointmentB->fresh()->symptom_description);
    }
}
