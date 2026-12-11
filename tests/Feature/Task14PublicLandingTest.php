<?php

namespace Tests\Feature;

use App\Models\Appointment;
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

class Task14PublicLandingTest extends TestCase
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

    public function test_guest_can_view_public_landing_with_real_catalog_and_slots_without_leaking_patient_pii(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $tomorrow = Carbon::tomorrow()->toDateString();

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '08:30:00',
            'end_time' => '09:00:00',
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-SECRET-PII-01',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $tomorrow,
            'start_time' => '08:30:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Tra Cứu Lịch Trống Công Khai')
            ->assertSee('Nội tổng quát')
            ->assertSee($doctorUser->name)
            ->assertSee('08:30 – 09:00')
            ->assertSee('Còn 2/3 chỗ')
            ->assertDontSee('SC-SECRET-PII-01')
            ->assertDontSee((string) $patient->cccd);
    }

    public function test_public_schedules_api_filters_properly_and_excludes_day_off_full_and_past_slots(): void
    {
        $doctorA = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $doctorB = User::where('email', 'bs.tranthib@smartclinic.vn')->firstOrFail()->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $tomorrow = Carbon::tomorrow()->toDateString();
        $yesterday = Carbon::yesterday()->toDateString();

        // 1. Ca hợp lệ còn chỗ của Bác sĩ A
        $validSlot = Schedule::create([
            'doctor_id' => $doctorA->doctor_id,
            'clinic_id' => $doctorA->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        // 2. Ca nghỉ đột xuất (bị loại)
        Schedule::create([
            'doctor_id' => $doctorA->doctor_id,
            'clinic_id' => $doctorA->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_CANCELLED,
            'is_day_off' => true,
        ]);

        // 3. Ca đã đầy chỗ (bị loại)
        $fullSlot = Schedule::create([
            'doctor_id' => $doctorA->doctor_id,
            'clinic_id' => $doctorA->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-FULL-PRIVATE',
            'patient_id' => $patient->id,
            'doctor_id' => $doctorA->doctor_id,
            'schedule_id' => $fullSlot->schedule_id,
            'appointment_date' => $tomorrow,
            'start_time' => '11:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        // 4. Ca quá khứ (bị loại)
        Schedule::create([
            'doctor_id' => $doctorA->doctor_id,
            'clinic_id' => $doctorA->clinic_id,
            'work_date' => $yesterday,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        // 5. Ca hợp lệ của Bác sĩ B (chuyên khoa khác)
        Schedule::create([
            'doctor_id' => $doctorB->doctor_id,
            'clinic_id' => $doctorB->clinic_id,
            'work_date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        // Lọc theo chuyên khoa + ngày của Bác sĩ A -> chỉ trả đúng 1 ca $validSlot
        $res = $this->getJson(route('public.schedules', [
            'specialty_id' => $doctorA->specialty_id,
            'doctor_id' => $doctorA->doctor_id,
            'work_date' => $tomorrow,
        ]));

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'total' => 1,
            ]);

        $this->assertSame($validSlot->schedule_id, $res->json('data.0.schedule_id'));
        $this->assertSame(2, $res->json('data.0.remaining_slots'));

        // Đảm bảo JSON công khai không chứa dữ liệu nhạy cảm của bệnh nhân
        $rawJson = $res->getContent();
        $this->assertStringNotContainsString('SC-FULL-PRIVATE', (string) $rawJson);
        $this->assertStringNotContainsString((string) $patient->cccd, (string) $rawJson);
    }

    public function test_patient_portal_navbar_uses_balanced_single_line_classes(): void
    {
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $this->actingAs($patient)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('whitespace-nowrap shrink-0', false)
            ->assertSee('Đặt lịch khám')
            ->assertSee('Lịch hẹn của tôi')
            ->assertSee('Hồ sơ CCCD')
            ->assertSee('Đặt lịch ngay');
    }
}
