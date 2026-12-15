<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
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

class Task16WalkInAndSecurityTest extends TestCase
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

    public function test_receptionist_can_create_walk_in_booking_for_new_patient_with_immediate_checkin_and_audit_log(): void
    {
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $today = Carbon::today()->toDateString();

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $response = $this->actingAs($receptionist)->post(route('receptionist.walk-in.store'), [
            'schedule_id' => $schedule->schedule_id,
            'name' => 'Nguyễn Vãng Lai',
            'cccd' => '038204009876',
            'phone' => '0987654321',
            'dob' => '1994-06-15',
            'symptom_description' => 'Đau đầu mệt mỏi đến khám trực tiếp',
            'check_in_now' => '1',
        ]);

        $response->assertRedirect();

        $newPatient = User::where('cccd', '038204009876')->firstOrFail();
        $this->assertTrue($newPatient->isPatient());
        $this->assertSame('Nguyễn Vãng Lai', $newPatient->name);

        $appointment = Appointment::where('patient_id', $newPatient->id)->firstOrFail();
        $this->assertSame(Appointment::STATUS_CHECKED_IN, $appointment->status);
        $this->assertSame(1, $appointment->queue_number);
        $this->assertSame(Schedule::STATUS_FULL, $schedule->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment.walk_in_booked',
            'target_id' => $appointment->appointment_id,
            'actor_id' => $receptionist->id,
        ]);

        // Kiểm tra AuditLog tuyệt đối không lưu CCCD thô
        $log = AuditLog::where('action', 'appointment.walk_in_booked')->firstOrFail();
        $this->assertStringNotContainsString('038204009876', json_encode($log->new_values));
    }

    public function test_walk_in_reuses_existing_patient_by_cccd_prevents_double_booking_and_blocks_non_receptionist(): void
    {
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $tomorrow = Carbon::tomorrow()->toDateString();

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $payload = [
            'schedule_id' => $schedule->schedule_id,
            'name' => $patient->name,
            'cccd' => $patient->cccd,
            'phone' => $patient->phone,
            'dob' => $patient->dob->format('Y-m-d'),
            'check_in_now' => false,
        ];

        // Các vai trò ngoài Lễ tân bị chặn 403
        $this->actingAs($patient)->postJson(route('receptionist.walk-in.store'), $payload)->assertForbidden();
        $this->actingAs($admin)->postJson(route('receptionist.walk-in.store'), $payload)->assertForbidden();
        $this->actingAs($doctorUser)->postJson(route('receptionist.walk-in.store'), $payload)->assertForbidden();

        // Lễ tân tạo thành công và dùng lại đúng tài khoản bệnh nhân cũ
        $userCountBefore = User::count();
        $res = $this->actingAs($receptionist)->postJson(route('receptionist.walk-in.store'), $payload);
        $res->assertCreated()
            ->assertJson([
                'success' => true,
                'is_new_patient' => false,
            ]);
        $this->assertSame($userCountBefore, User::count());

        // Đặt tiếp vào đúng khung giờ vừa đầy chỗ -> bị chặn 422 (LH05)
        $this->actingAs($receptionist)->postJson(route('receptionist.walk-in.store'), [
            'schedule_id' => $schedule->schedule_id,
            'name' => 'Khách Thứ Hai',
            'cccd' => '038204007777',
            'phone' => '0977777777',
            'dob' => '1992-01-01',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('schedule_id');
    }

    public function test_security_headers_and_cccd_pii_masking_are_enforced_across_portals(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $rawCccd = (string) $patient->cccd;
        $maskedCccd = $patient->maskedCccd();
        $this->assertStringStartsWith('********', $maskedCccd);
        $this->assertStringEndsWith(substr($rawCccd, -4), $maskedCccd);

        $today = Carbon::today()->toDateString();
        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-PII-MASK1',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $today,
            'start_time' => '11:00:00',
            'queue_number' => 1,
            'status' => Appointment::STATUS_CHECKED_IN,
        ]);

        // 1. Security Headers trên trang công khai
        $homeRes = $this->get(route('home'));
        $homeRes->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=(self)', (string) $homeRes->headers->get('Permissions-Policy'));

        // 2. Lễ tân thấy CCCD đã che (không lộ 12 số gốc)
        $this->actingAs($receptionist)
            ->get(route('receptionist.checkin.index', ['date' => $today]))
            ->assertOk()
            ->assertSee($maskedCccd)
            ->assertDontSee($rawCccd);

        // 3. Admin Users thấy CCCD đã che
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($maskedCccd)
            ->assertDontSee($rawCccd);

        // 4. Bác sĩ Queue thấy CCCD đã che
        $this->actingAs($doctorUser)
            ->get(route('doctor.queue.index', ['date' => $today]))
            ->assertOk()
            ->assertSee($maskedCccd)
            ->assertDontSee($rawCccd);
    }

    public function test_walk_in_links_existing_incomplete_patient_by_email_and_blocks_conflicting_cccd_email(): void
    {
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient1 = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patient2 = User::where('email', 'patient2@smartclinic.vn')->firstOrFail(); // chưa có CCCD
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $tomorrow = Carbon::tomorrow()->toDateString();

        $slot1 = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '13:30:00',
            'end_time' => '14:00:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        // 1. Trùng email của patient2 (chưa có CCCD) -> tự nhận đúng hồ sơ & cập nhật CCCD
        $resOk = $this->actingAs($receptionist)->postJson(route('receptionist.walk-in.store'), [
            'schedule_id' => $slot1->schedule_id,
            'name' => $patient2->name,
            'cccd' => '038204005566',
            'phone' => '0955667788',
            'dob' => '1998-03-10',
            'email' => $patient2->email,
            'check_in_now' => true,
        ]);

        $resOk->assertCreated()
            ->assertJson([
                'success' => true,
                'is_new_patient' => false,
            ]);

        $this->assertSame('038204005566', $patient2->fresh()->cccd);

        // 2. Trùng email của patient1 (đã có CCCD khác) với 1 số CCCD mới -> bị chặn 422
        $this->actingAs($receptionist)->postJson(route('receptionist.walk-in.store'), [
            'schedule_id' => $slot1->schedule_id,
            'name' => 'Người Khác',
            'cccd' => '038204009911',
            'phone' => '0999112233',
            'dob' => '1993-02-02',
            'email' => $patient1->email,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }
}
