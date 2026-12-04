<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use App\Support\QrCodeSvg;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SpecialtySeeder;
use Database\Seeders\SymptomSeeder;
use Database\Seeders\UserAndDoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class Task12QrChartsCsvAndUxTest extends TestCase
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

    public function test_patient_receipt_renders_valid_offline_qr_svg_and_print_controls(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $today = Carbon::today()->toDateString();
        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '08:00:00',
            'end_time' => '08:30:00',
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $appointment = Appointment::create([
            'appointment_code' => 'SC-20261202-QR01',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $today,
            'start_time' => '08:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($patient)
            ->get(route('patient.booking.receipt', $appointment));

        $response->assertOk()
            ->assertSee('src="data:image/png;base64,', false)
            ->assertSee('data-qr-value="SC-20261202-QR01"', false)
            ->assertSee('download="qr-SC-20261202-QR01.png"', false)
            ->assertSee('Tải ảnh QR (.png)')
            ->assertSee('In phiếu hẹn')
            ->assertSee('Sao chép mã')
            ->assertSee('Xuất trình mã QR tại quầy Lễ tân')
            ->assertSee('no-print', false);

        // Kiểm chứng nhị phân PNG chuẩn RFC 2083 & SVG thoát XSS
        $png = QrCodeSvg::generatePngBinary('SC-20261202-QR01');
        $this->assertTrue(str_starts_with($png, "\x89PNG\r\n\x1A\n"), 'Ảnh QR phải đúng chữ ký định dạng PNG');
        $imageInfo = getimagesizefromstring($png);
        $this->assertNotFalse($imageInfo);
        $this->assertSame('image/png', $imageInfo['mime']);
        $this->assertGreaterThanOrEqual(200, $imageInfo[0]);

        $svg = QrCodeSvg::generate('SC-<XSS>&"TEST"');
        $xml = simplexml_load_string($svg);
        $this->assertNotFalse($xml);
        $this->assertStringContainsString('data-qr-value="SC-&lt;XSS&gt;&amp;&quot;TEST&quot;"', $svg);

        $this->expectException(InvalidArgumentException::class);
        QrCodeSvg::generate('   ');
    }

    public function test_admin_dashboard_filters_statistics_and_charts_by_period(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $doctor = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail()->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $dates = [
            'today' => [Carbon::today()->toDateString(), Appointment::STATUS_COMPLETED, 'SC-T12-TODAY'],
            '10d' => [Carbon::today()->subDays(10)->toDateString(), Appointment::STATUS_PENDING, 'SC-T12-10DAYS'],
            '45d' => [Carbon::today()->subDays(45)->toDateString(), Appointment::STATUS_CANCELLED, 'SC-T12-45DAYS'],
        ];

        foreach ($dates as [$date, $status, $code]) {
            $schedule = Schedule::create([
                'doctor_id' => $doctor->doctor_id,
                'clinic_id' => $doctor->clinic_id,
                'work_date' => $date,
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'max_patients' => 3,
                'status' => Schedule::STATUS_AVAILABLE,
                'is_day_off' => false,
            ]);

            Appointment::create([
                'appointment_code' => $code,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->doctor_id,
                'schedule_id' => $schedule->schedule_id,
                'appointment_date' => $date,
                'start_time' => '09:00:00',
                'status' => $status,
                'cancel_reason' => $status === Appointment::STATUS_CANCELLED ? 'Vắng mặt quá 15 phút' : null,
            ]);
        }

        $resToday = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => 'today']));
        $resToday->assertOk()
            ->assertSee('Biểu Đồ Tỷ Trọng Trạng Thái Lịch Hẹn')
            ->assertSee('Biểu Đồ Lượt Khám Theo Chuyên Khoa')
            ->assertSee('Xuất báo cáo CSV');
        $this->assertSame(1, $resToday->viewData('stats')['total_appointments']);
        $this->assertSame(1, $resToday->viewData('stats')['completed']);

        $res7d = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '7d']));
        $res7d->assertOk();
        $this->assertSame(1, $res7d->viewData('stats')['total_appointments']);

        $res30d = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '30d']));
        $res30d->assertOk();
        $this->assertSame(2, $res30d->viewData('stats')['total_appointments']);

        // Mặc định hoặc tham số lạ tự quay về 'all'
        $resFallback = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => 'invalid']));
        $resFallback->assertOk();
        $this->assertSame('all', $resFallback->viewData('period'));
        $this->assertSame(3, $resFallback->viewData('stats')['total_appointments']);
    }

    public function test_admin_can_export_utf8_bom_csv_by_period_with_formula_injection_protection_and_non_admin_is_forbidden(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;

        $today = Carbon::today()->toDateString();
        $oldDate = Carbon::today()->subDays(40)->toDateString();

        $s1 = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-CSV-TODAY',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $s1->schedule_id,
            'appointment_date' => $today,
            'start_time' => '10:00:00',
            'queue_number' => 2,
            'status' => Appointment::STATUS_COMPLETED,
            'examination_note' => '=HYPERLINK("http://evil.test","click")',
        ]);

        $s2 = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $oldDate,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-CSV-OLD',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $s2->schedule_id,
            'appointment_date' => $oldDate,
            'start_time' => '10:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.dashboard.export-csv', ['period' => 'today']));

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));

        $content = $csvResponse->streamedContent();
        $this->assertTrue(str_starts_with($content, "\xEF\xBB\xBF"), 'CSV phải bắt đầu bằng UTF-8 BOM');
        $this->assertStringContainsString('Mã phiếu hẹn', $content);
        $this->assertStringContainsString('SC-CSV-TODAY', $content);
        $this->assertStringNotContainsString('SC-CSV-OLD', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);

        // Chặn 403 đối với mọi vai trò không phải Admin (PQ09/PQ12)
        $this->actingAs($patient)->get(route('admin.dashboard.export-csv'))->assertForbidden();
        $this->actingAs($doctorUser)->get(route('admin.dashboard.export-csv'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('admin.dashboard.export-csv'))->assertForbidden();
    }

    public function test_ajax_endpoints_enforce_403_incomplete_profile_and_429_rate_limit_cleanly(): void
    {
        // Bệnh nhân thiếu CCCD gọi JSON bị chặn 403 tiếng Việt (SC03/LH17)
        $incompletePatient = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();

        $res403 = $this->actingAs($incompletePatient)
            ->postJson(route('patient.symptoms.analyze'), [
                'symptoms_text' => 'Đau đầu kèm sốt nhẹ hai ngày nay',
            ]);

        $res403->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
        $this->assertStringContainsString('SC03', (string) $res403->json('message'));

        // Bệnh nhân đủ hồ sơ xem trang booking có xử lý tiếng Việt cho 429 & bị chặn ở lần thứ 16/phút
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $this->actingAs($patient)
            ->get(route('patient.booking'))
            ->assertOk()
            ->assertSee('vượt giới hạn 15 lần/phút');

        for ($i = 0; $i < 15; $i++) {
            $this->actingAs($patient)->postJson(route('patient.symptoms.analyze'), [
                'symptoms_text' => 'Ho khan đau rát họng',
            ])->assertOk();
        }

        $this->actingAs($patient)->postJson(route('patient.symptoms.analyze'), [
            'symptoms_text' => 'Ho khan đau rát họng',
        ])->assertStatus(429);
    }

    public function test_receptionist_can_quick_checkin_via_qr_code_and_rescan_returns_friendly_notice(): void
    {
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $today = Carbon::today()->toDateString();
        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'max_patients' => 3,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $appointment = Appointment::create([
            'appointment_code' => 'SC-20261204-QR99',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $today,
            'start_time' => '14:00:00',
            'status' => Appointment::STATUS_PENDING,
        ]);

        // Quét QR lần 1 -> chuyển sang checked_in & cấp STT #1
        $firstScan = $this->actingAs($receptionist)
            ->postJson(route('receptionist.checkin.qr'), [
                'qr_code' => '  sc-20261204-qr99  ',
            ]);

        $firstScan->assertOk()
            ->assertJson([
                'success' => true,
                'already_checked_in' => false,
                'data' => [
                    'appointment_code' => 'SC-20261204-QR99',
                    'status' => Appointment::STATUS_CHECKED_IN,
                    'queue_number' => 1,
                ],
            ]);

        // Bệnh nhân tải lại phiếu hẹn thấy ngay Đã tiếp nhận + STT #1
        $this->actingAs($patient)
            ->get(route('patient.booking.receipt', $appointment))
            ->assertOk()
            ->assertSee('Đã tiếp nhận (Check-in)')
            ->assertSee('STT #1');

        // Quét lại lần 2 -> không tăng STT trùng, trả cảnh báo thân thiện
        $secondScan = $this->actingAs($receptionist)
            ->postJson(route('receptionist.checkin.qr'), [
                'qr_code' => 'SC-20261204-QR99',
            ]);

        $secondScan->assertOk()
            ->assertJson([
                'success' => true,
                'already_checked_in' => true,
                'data' => [
                    'queue_number' => 1,
                ],
            ]);

        // Quét mã không tồn tại -> 422
        $this->actingAs($receptionist)
            ->postJson(route('receptionist.checkin.qr'), [
                'qr_code' => 'SC-KHONG-TON-TAI',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('qr_code');
    }

    public function test_non_receptionist_cannot_use_qr_checkin_and_day_off_qr_is_blocked(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctor = $doctorUser->doctor;
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $today = Carbon::today()->toDateString();
        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'max_patients' => 2,
            'status' => Schedule::STATUS_CANCELLED,
            'is_day_off' => true,
        ]);

        Appointment::create([
            'appointment_code' => 'SC-20261204-LH16',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => $today,
            'start_time' => '15:00:00',
            'status' => Appointment::STATUS_PENDING,
            'is_affected_by_leave' => true,
        ]);

        // Bệnh nhân, Bác sĩ, Admin đều không được quét Check-in (PQ07)
        $this->actingAs($patient)->postJson(route('receptionist.checkin.qr'), ['qr_code' => 'SC-20261204-LH16'])->assertForbidden();
        $this->actingAs($doctorUser)->postJson(route('receptionist.checkin.qr'), ['qr_code' => 'SC-20261204-LH16'])->assertForbidden();
        $this->actingAs($admin)->postJson(route('receptionist.checkin.qr'), ['qr_code' => 'SC-20261204-LH16'])->assertForbidden();

        // Lễ tân quét phiếu thuộc ca nghỉ đột xuất LH16 -> bị chặn 422
        $this->actingAs($receptionist)
            ->postJson(route('receptionist.checkin.qr'), ['qr_code' => 'SC-20261204-LH16'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('appointment');
    }
}
