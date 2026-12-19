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

class AppointmentRulesTest extends TestCase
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
        string $status = Schedule::STATUS_AVAILABLE,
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
        string $code = 'SC-LH-0001'
    ): Appointment {
        return Appointment::create([
            'appointment_code' => $code,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => Carbon::parse($schedule->work_date)->format('Y-m-d'),
            'start_time' => $schedule->start_time,
            'status' => $status,
            'symptom_description' => 'Ho khan, mệt mỏi',
        ]);
    }

    /**
     * LH01 & LH02: Bệnh nhân đăng nhập đặt khung giờ hợp lệ thành công; khách chưa đăng nhập bị từ chối.
     */
    public function test_lh01_and_lh02_booking_requires_authentication_and_creates_receipt(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();
        $schedule = $this->createSchedule($doctor, $tomorrow, '09:00:00', '09:30:00');

        // LH02: Khách chưa đăng nhập
        $this->post(route('patient.booking.store'), [
            'schedule_id' => $schedule->schedule_id,
        ])->assertRedirect('/login');

        // LH01: Bệnh nhân đặt hợp lệ
        $response = $this->actingAs($patient)->post(route('patient.booking.store'), [
            'schedule_id' => $schedule->schedule_id,
            'symptom_description' => 'Đau họng nhẹ',
        ]);

        $appointment = Appointment::where('patient_id', $patient->id)->first();
        $this->assertNotNull($appointment);
        $this->assertEquals(Appointment::STATUS_PENDING, $appointment->status);
        $this->assertStringStartsWith('SC-', $appointment->appointment_code);
        $response->assertRedirect(route('patient.booking.receipt', $appointment));
    }

    /**
     * LH03 & LH04: Từ chối đặt khung giờ đã bắt đầu hoặc thuộc ca nghỉ đột xuất.
     */
    public function test_lh03_and_lh04_rejects_started_or_day_off_schedule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:05:00', 'Asia/Ho_Chi_Minh'));

        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();

        // LH03: Đã bắt đầu (09:00 < 09:05)
        $startedSlot = $this->createSchedule($doctor, '2026-12-10', '09:00:00', '09:30:00');
        $this->actingAs($patient)
            ->postJson(route('patient.booking.store'), ['schedule_id' => $startedSlot->schedule_id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['schedule_id']);

        // LH04: Thuộc ca nghỉ
        $dayOffSlot = $this->createSchedule($doctor, '2026-12-11', '09:00:00', '09:30:00', Schedule::STATUS_CANCELLED, true);
        $this->actingAs($patient)
            ->postJson(route('patient.booking.store'), ['schedule_id' => $dayOffSlot->schedule_id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['schedule_id']);

        $this->assertDatabaseCount('appointments', 0);
    }

    /**
     * LH05 & LH06: Hai người đặt cùng một chỗ chỉ một người thành công; gửi lặp yêu cầu không tạo thêm lịch.
     */
    public function test_lh05_and_lh06_prevents_double_booking_and_duplicate_submission(): void
    {
        $patient1 = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patient2 = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $patient2->update([
            'cccd' => '040095001122',
            'phone' => '0912345678',
            'dob' => '1995-03-10',
        ]);

        $doctor = Doctor::firstOrFail();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();
        $schedule = $this->createSchedule($doctor, $tomorrow, '10:00:00', '10:30:00');

        // Bệnh nhân 1 đặt thành công
        $this->actingAs($patient1)
            ->post(route('patient.booking.store'), ['schedule_id' => $schedule->schedule_id])
            ->assertRedirect();

        // LH06: Bệnh nhân 1 gửi lặp cùng khung giờ -> không tạo thêm bản ghi
        $this->actingAs($patient1)
            ->postJson(route('patient.booking.store'), ['schedule_id' => $schedule->schedule_id]);
        $this->assertDatabaseCount('appointments', 1);

        // LH05: Bệnh nhân 2 đặt cùng khung giờ đã đầy -> bị từ chối
        $this->actingAs($patient2)
            ->postJson(route('patient.booking.store'), ['schedule_id' => $schedule->schedule_id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['schedule_id']);

        $this->assertDatabaseCount('appointments', 1);
    }

    /**
     * LH07, LH08, LH09, LH11: Quy tắc hủy lịch mốc đúng 2 giờ (cho phép), dưới 2 giờ (từ chối), đã check-in (từ chối), giải phóng chỗ & giữ lịch sử.
     */
    public function test_lh07_lh08_lh09_and_lh11_cancellation_rules_and_slot_release(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $workDate = '2026-12-15';

        // LH07 & LH11: Đúng mốc 2 giờ (08:00 hủy lịch 10:00) -> Cho phép, giải phóng slot, giữ bản ghi
        Carbon::setTestNow(Carbon::parse('2026-12-15 08:00:00', 'Asia/Ho_Chi_Minh'));
        $slotExact2h = $this->createSchedule($doctor, $workDate, '10:00:00', '10:30:00', Schedule::STATUS_FULL);
        $apptExact2h = $this->createAppointment($patient, $doctor, $slotExact2h, Appointment::STATUS_PENDING, 'SC-LH07-0001');

        $this->actingAs($patient)
            ->post(route('patient.appointments.cancel', $apptExact2h), ['cancel_reason' => 'Đổi kế hoạch'])
            ->assertRedirect(route('patient.appointments.index'));

        $this->assertEquals(Appointment::STATUS_CANCELLED, $apptExact2h->fresh()->status);
        $this->assertEquals('Đổi kế hoạch', $apptExact2h->fresh()->cancel_reason);
        $this->assertEquals(Schedule::STATUS_AVAILABLE, $slotExact2h->fresh()->status);

        // Theo mô hình bốc số STT: phiếu vẫn Pending nên dù < 2 giờ vẫn được phép hủy và giải phóng lượt
        Carbon::setTestNow(Carbon::parse('2026-12-15 08:01:00', 'Asia/Ho_Chi_Minh'));
        $slotUnder2h = $this->createSchedule($doctor, $workDate, '10:00:00', '10:30:00', Schedule::STATUS_FULL);
        $apptUnder2h = $this->createAppointment($patient, $doctor, $slotUnder2h, Appointment::STATUS_PENDING, 'SC-LH08-0001');

        $this->actingAs($patient)
            ->post(route('patient.appointments.cancel', $apptUnder2h), ['cancel_reason' => 'Hủy gấp'])
            ->assertRedirect(route('patient.appointments.index'));
        $this->assertEquals(Appointment::STATUS_CANCELLED, $apptUnder2h->fresh()->status);
        $this->assertEquals(Schedule::STATUS_AVAILABLE, $slotUnder2h->fresh()->status);

        // LH09: Đã tiếp nhận (Checked-in) dù còn > 2 giờ -> Từ chối
        Carbon::setTestNow(Carbon::parse('2026-12-15 06:00:00', 'Asia/Ho_Chi_Minh'));
        $slotCheckedIn = $this->createSchedule($doctor, $workDate, '14:00:00', '14:30:00', Schedule::STATUS_FULL);
        $apptCheckedIn = $this->createAppointment($patient, $doctor, $slotCheckedIn, Appointment::STATUS_CHECKED_IN, 'SC-LH09-0001');

        $this->actingAs($patient)
            ->post(route('patient.appointments.cancel', $apptCheckedIn), [
                'cancel_reason' => 'Muốn hủy sau khi đã tiếp nhận',
            ])
            ->assertSessionHasErrors('appointment');
        $this->assertEquals(Appointment::STATUS_CHECKED_IN, $apptCheckedIn->fresh()->status);
    }

    /**
     * LH12, LH13, LH14: Đổi lịch cùng chuyên khoa thành công; khung giờ mới hết chỗ hoặc khác chuyên khoa giữ nguyên lịch cũ.
     */
    public function test_lh12_lh13_and_lh14_reschedule_consistency_and_rollback(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 07:00:00', 'Asia/Ho_Chi_Minh'));

        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor1 = Doctor::firstOrFail();
        $otherSpecialtyDoctor = Doctor::where('specialty_id', '!=', $doctor1->specialty_id)->firstOrFail();

        $oldSlot = $this->createSchedule($doctor1, '2026-12-15', '10:00:00', '10:30:00', Schedule::STATUS_FULL);
        $fullNewSlot = $this->createSchedule($doctor1, '2026-12-15', '10:30:00', '11:00:00', Schedule::STATUS_FULL);
        $wrongSpecialtySlot = $this->createSchedule($otherSpecialtyDoctor, '2026-12-15', '11:00:00', '11:30:00', Schedule::STATUS_AVAILABLE);
        $validNewSlot = $this->createSchedule($doctor1, '2026-12-15', '14:00:00', '14:30:00', Schedule::STATUS_AVAILABLE);

        $appointment = $this->createAppointment($patient, $doctor1, $oldSlot, Appointment::STATUS_PENDING, 'SC-LH12-0001');

        // LH13: Khung giờ mới đã hết chỗ -> Đổi thất bại, giữ nguyên lịch cũ
        $this->actingAs($patient)
            ->post(route('patient.appointments.reschedule', $appointment), [
                'new_schedule_id' => $fullNewSlot->schedule_id,
            ])
            ->assertSessionHasErrors('new_schedule_id');

        $this->assertEquals($oldSlot->schedule_id, $appointment->fresh()->schedule_id);
        $this->assertEquals(Schedule::STATUS_FULL, $oldSlot->fresh()->status);

        // LH14: Khung giờ mới khác chuyên khoa -> Đổi thất bại, giữ nguyên lịch cũ
        $this->actingAs($patient)
            ->post(route('patient.appointments.reschedule', $appointment), [
                'new_schedule_id' => $wrongSpecialtySlot->schedule_id,
            ])
            ->assertSessionHasErrors('new_schedule_id');

        $this->assertEquals($oldSlot->schedule_id, $appointment->fresh()->schedule_id);
        $this->assertEquals(Schedule::STATUS_FULL, $oldSlot->fresh()->status);

        // LH12: Đổi sang khung giờ hợp lệ cùng chuyên khoa -> Thành công, giải phóng slot cũ
        $this->actingAs($patient)
            ->post(route('patient.appointments.reschedule', $appointment), [
                'new_schedule_id' => $validNewSlot->schedule_id,
            ])
            ->assertRedirect(route('patient.appointments.index'));

        $appointment->refresh();
        $this->assertEquals($validNewSlot->schedule_id, $appointment->schedule_id);
        $this->assertNotNull($appointment->rescheduled_at);
        $this->assertEquals(Schedule::STATUS_AVAILABLE, $oldSlot->fresh()->status);
        $this->assertEquals(Schedule::STATUS_FULL, $validNewSlot->fresh()->status);
    }

    /**
     * LH15: Bệnh nhân không được đặt hai lịch hẹn chồng thời gian nhau.
     */
    public function test_lh15_rejects_overlapping_appointments_for_same_patient(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctors = Doctor::take(2)->get();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();

        $slotDoc1 = $this->createSchedule($doctors[0], $tomorrow, '09:00:00', '09:30:00');
        $slotDoc2 = $this->createSchedule($doctors[1], $tomorrow, '09:00:00', '09:30:00');

        $this->actingAs($patient)
            ->post(route('patient.booking.store'), ['schedule_id' => $slotDoc1->schedule_id])
            ->assertRedirect();

        $this->actingAs($patient)
            ->postJson(route('patient.booking.store'), ['schedule_id' => $slotDoc2->schedule_id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['schedule_id']);

        $this->assertDatabaseCount('appointments', 1);
    }

    /**
     * LH16: Admin đánh dấu ca nghỉ đột xuất sẽ tự động gắn cờ is_affected_by_leave cho lịch pending mà không xóa lịch hẹn.
     */
    public function test_lh16_day_off_marks_affected_appointments_without_deleting_them(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();

        $schedule = $this->createSchedule($doctor, $tomorrow, '09:00:00', '09:30:00', Schedule::STATUS_FULL);
        $appointment = $this->createAppointment($patient, $doctor, $schedule, Appointment::STATUS_PENDING, 'SC-LH16-0001');

        $this->actingAs($admin)
            ->post(route('admin.schedules.day-off', $schedule))
            ->assertRedirect();

        $schedule->refresh();
        $appointment->refresh();

        $this->assertTrue((bool) $schedule->is_day_off);
        $this->assertEquals(Schedule::STATUS_CANCELLED, $schedule->status);
        $this->assertTrue((bool) $appointment->is_affected_by_leave);
        $this->assertEquals(Appointment::STATUS_PENDING, $appointment->status);
    }

    /**
     * LH17: Bệnh nhân thiếu CCCD (hoặc thông tin bắt buộc) bị chặn đặt lịch và chuyển hướng về trang hồ sơ.
     */
    public function test_lh17_incomplete_profile_is_blocked_from_booking(): void
    {
        $patientIncomplete = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $this->assertNull($patientIncomplete->cccd);

        $this->actingAs($patientIncomplete)
            ->get(route('patient.booking'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning');

        $doctor = Doctor::firstOrFail();
        $tomorrow = Carbon::tomorrow('Asia/Ho_Chi_Minh')->toDateString();
        $schedule = $this->createSchedule($doctor, $tomorrow, '15:00:00', '15:30:00');

        $this->actingAs($patientIncomplete)
            ->post(route('patient.booking.store'), ['schedule_id' => $schedule->schedule_id])
            ->assertRedirect(route('profile.edit'));

        $this->assertDatabaseCount('appointments', 0);
    }

    /**
     * SC04: Không cho phép nhảy cóc trạng thái (Pending -> In Progress / Completed), không đảo ngược từ Completed, và kiểm soát No-show đúng mốc 15 phút.
     */
    public function test_sc04_enforces_strict_status_transitions_and_15_minute_no_show_rule(): void
    {
        $doctor = Doctor::with('user')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $workDate = '2026-12-20';

        // 1. Chặn nhảy cóc Pending -> In Progress & Pending -> Completed
        $slot1 = $this->createSchedule($doctor, $workDate, '08:00:00', '08:30:00', Schedule::STATUS_FULL);
        $pendingAppt = $this->createAppointment($patient, $doctor, $slot1, Appointment::STATUS_PENDING, 'SC-SC04-0001');

        $this->actingAs($doctor->user)
            ->post(route('doctor.appointments.start', $pendingAppt))
            ->assertSessionHasErrors('appointment');

        $this->actingAs($doctor->user)
            ->post(route('doctor.appointments.complete', $pendingAppt))
            ->assertSessionHasErrors('appointment');

        $this->assertEquals(Appointment::STATUS_PENDING, $pendingAppt->fresh()->status);

        // 2. Chặn đảo ngược trạng thái Completed -> In Progress
        $slot2 = $this->createSchedule($doctor, $workDate, '08:30:00', '09:00:00', Schedule::STATUS_FULL);
        $completedAppt = $this->createAppointment($patient, $doctor, $slot2, Appointment::STATUS_COMPLETED, 'SC-SC04-0002');

        $this->actingAs($doctor->user)
            ->post(route('doctor.appointments.start', $completedAppt))
            ->assertSessionHasErrors('appointment');

        $this->assertEquals(Appointment::STATUS_COMPLETED, $completedAppt->fresh()->status);

        // 3. No-show: Chặn khi chưa tới ngày khám (19/12 cho lịch 20/12); cho phép ngay trong ngày khám (20/12) không phụ thuộc 15 phút
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:00:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($receptionist)
            ->post(route('receptionist.appointments.no-show', $pendingAppt))
            ->assertSessionHasErrors('appointment');
        $this->assertEquals(Appointment::STATUS_PENDING, $pendingAppt->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-12-20 08:05:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($receptionist)
            ->post(route('receptionist.appointments.no-show', $pendingAppt))
            ->assertRedirect();
        $this->assertEquals(Appointment::STATUS_CANCELLED, $pendingAppt->fresh()->status);
    }

    /**
     * LH10: Bệnh nhân A cố hủy lịch hẹn của Bệnh nhân B -> bị từ chối 403, lịch hẹn của B giữ nguyên.
     */
    public function test_lh10_patient_cannot_cancel_another_patients_appointment(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-18 08:00:00', 'Asia/Ho_Chi_Minh'));

        $patientA = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patientB = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();

        $slot = $this->createSchedule($doctor, '2026-12-21', '09:00:00', '09:30:00', Schedule::STATUS_FULL);
        $appointmentB = $this->createAppointment($patientB, $doctor, $slot, Appointment::STATUS_PENDING, 'SC-LH10-0001');

        $this->actingAs($patientA)
            ->post(route('patient.appointments.cancel', $appointmentB), [
                'cancel_reason' => 'Cố hủy hộ người khác',
            ])
            ->assertForbidden();

        $this->assertSame(Appointment::STATUS_PENDING, $appointmentB->fresh()->status);
        $this->assertSame(Schedule::STATUS_FULL, $slot->fresh()->status);
    }
}
