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

class DoctorExaminationQueueTest extends TestCase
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

    private function createSchedule(Doctor $doctor, string $workDate, string $startTime = '08:00:00'): Schedule
    {
        return Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => $workDate,
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addMinutes(30)->format('H:i:s'),
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);
    }

    private function createAppointment(
        User $patient,
        Doctor $doctor,
        Schedule $schedule,
        string $status,
        string $code,
        ?int $queueNumber = null,
        ?string $symptomDescription = 'Đau họng, ho khan kéo dài 3 ngày',
        ?array $aiExtractedData = null
    ): Appointment {
        return Appointment::create([
            'appointment_code' => $code,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->doctor_id,
            'schedule_id' => $schedule->schedule_id,
            'appointment_date' => Carbon::parse($schedule->work_date)->format('Y-m-d'),
            'start_time' => $schedule->start_time,
            'queue_number' => $queueNumber,
            'status' => $status,
            'symptom_description' => $symptomDescription,
            'ai_extracted_data' => $aiExtractedData ? json_encode($aiExtractedData, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    public function test_doctor_only_sees_own_assigned_appointments_and_symptom_details(): void
    {
        $doctorUserA = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctorUserB = User::where('email', 'bs.levanc@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $doctorA = $doctorUserA->doctor;
        $doctorB = $doctorUserB->doctor;
        $today = Carbon::today()->toDateString();

        $scheduleA = $this->createSchedule($doctorA, $today, '08:00:00');
        $scheduleB = $this->createSchedule($doctorB, $today, '08:30:00');

        $apptA = $this->createAppointment(
            $patient,
            $doctorA,
            $scheduleA,
            Appointment::STATUS_CHECKED_IN,
            'SC-DOCA-0001',
            1,
            'Đau bụng âm ỉ vùng thượng vị',
            [
                'matched_symptoms' => [['symptom_name' => 'Đau bụng']],
                'recommended_specialty' => ['specialty_name' => 'Nội tổng quát'],
            ]
        );
        $apptB = $this->createAppointment(
            $patient,
            $doctorB,
            $scheduleB,
            Appointment::STATUS_CHECKED_IN,
            'SC-DOCB-0002',
            1,
            'Nghẹt mũi kéo dài'
        );

        $response = $this->actingAs($doctorUserA)->get(route('doctor.queue.index', ['date' => $today]));

        $response->assertStatus(200)
            ->assertSee($apptA->appointment_code)
            ->assertSee('Đau bụng âm ỉ vùng thượng vị')
            ->assertDontSee($apptB->appointment_code);
    }

    public function test_doctor_can_start_and_complete_checked_in_appointment_in_valid_order(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $schedule = $this->createSchedule($doctorUser->doctor, $today, '09:00:00');
        $appointment = $this->createAppointment(
            $patient,
            $doctorUser->doctor,
            $schedule,
            Appointment::STATUS_CHECKED_IN,
            'SC-FLOW-0001',
            1
        );

        // Checked-in -> In Progress
        $startRes = $this->actingAs($doctorUser)->post(route('doctor.appointments.start', $appointment));
        $startRes->assertSessionHasNoErrors();
        $freshStarted = $appointment->fresh();
        $this->assertEquals(Appointment::STATUS_IN_PROGRESS, $freshStarted->status);
        $this->assertNotNull($freshStarted->exam_started_at);

        // In Progress -> Completed
        $completeRes = $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $appointment));
        $completeRes->assertSessionHasNoErrors();
        $this->assertEquals(Appointment::STATUS_COMPLETED, $appointment->fresh()->status);
    }

    public function test_doctor_cannot_skip_check_in_or_complete_before_in_progress(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $s1 = $this->createSchedule($doctorUser->doctor, $today, '09:30:00');
        $s2 = $this->createSchedule($doctorUser->doctor, $today, '10:00:00');

        $pendingAppointment = $this->createAppointment(
            $patient,
            $doctorUser->doctor,
            $s1,
            Appointment::STATUS_PENDING,
            'SC-SKIP-0001'
        );

        $checkedInAppointment = $this->createAppointment(
            $patient,
            $doctorUser->doctor,
            $s2,
            Appointment::STATUS_CHECKED_IN,
            'SC-SKIP-0002',
            1
        );

        // Chặn Pending -> In Progress (SC04 mục 3)
        $this->actingAs($doctorUser)
            ->post(route('doctor.appointments.start', $pendingAppointment))
            ->assertSessionHasErrors('appointment');
        $this->assertEquals(Appointment::STATUS_PENDING, $pendingAppointment->fresh()->status);

        // Chặn Pending -> Completed
        $this->actingAs($doctorUser)
            ->post(route('doctor.appointments.complete', $pendingAppointment))
            ->assertSessionHasErrors('appointment');

        // Chặn Checked-in -> Completed (bỏ qua In Progress)
        $this->actingAs($doctorUser)
            ->post(route('doctor.appointments.complete', $checkedInAppointment))
            ->assertSessionHasErrors('appointment');
        $this->assertEquals(Appointment::STATUS_CHECKED_IN, $checkedInAppointment->fresh()->status);
    }

    public function test_doctor_cannot_start_or_complete_another_doctors_appointment(): void
    {
        $doctorUserA = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctorUserB = User::where('email', 'bs.levanc@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $scheduleB = $this->createSchedule($doctorUserB->doctor, $today, '10:30:00');
        $apptB = $this->createAppointment(
            $patient,
            $doctorUserB->doctor,
            $scheduleB,
            Appointment::STATUS_CHECKED_IN,
            'SC-PQ06-0001',
            1
        );

        // Bác sĩ A không thể bắt đầu khám lượt của Bác sĩ B (PQ06)
        $this->actingAs($doctorUserA)
            ->post(route('doctor.appointments.start', $apptB))
            ->assertStatus(403);

        // Cập nhật sang In Progress rồi test Bác sĩ A không thể hoàn tất lượt của Bác sĩ B (PQ06)
        $apptB->update(['status' => Appointment::STATUS_IN_PROGRESS]);
        $this->actingAs($doctorUserA)
            ->post(route('doctor.appointments.complete', $apptB))
            ->assertStatus(403);

        $this->assertEquals(Appointment::STATUS_IN_PROGRESS, $apptB->fresh()->status);
    }

    public function test_receptionist_and_patient_cannot_access_doctor_examination_routes(): void
    {
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $schedule = $this->createSchedule($doctorUser->doctor, $today, '11:00:00');
        $appointment = $this->createAppointment(
            $patient,
            $doctorUser->doctor,
            $schedule,
            Appointment::STATUS_IN_PROGRESS,
            'SC-PQ08-0001',
            1
        );

        // Lễ tân không được truy cập hàng đợi bác sĩ hoặc hoàn tất khám (PQ08)
        $this->actingAs($receptionist)->get(route('doctor.queue.index'))->assertStatus(403);
        $this->actingAs($receptionist)->post(route('doctor.appointments.complete', $appointment))->assertStatus(403);

        // Bệnh nhân không được truy cập hàng đợi bác sĩ hoặc tự bắt đầu/hoàn tất khám
        $this->actingAs($patient)->get(route('doctor.queue.index'))->assertStatus(403);
        $this->actingAs($patient)->post(route('doctor.appointments.start', $appointment))->assertStatus(403);
    }

    public function test_doctor_queue_renders_extracted_symptoms_and_specialty_from_booking_ai_payload(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $schedule1 = $this->createSchedule($doctorUser->doctor, $today, '13:00:00');
        $schedule2 = $this->createSchedule($doctorUser->doctor, $today, '13:30:00');

        // Payload chuẩn do SymptomAnalysisService::formatResponse() trả về và lưu lúc đặt lịch
        $this->createAppointment(
            $patient,
            $doctorUser->doctor,
            $schedule1,
            Appointment::STATUS_CHECKED_IN,
            'SC-AI-0001',
            1,
            'Tôi bị đau họng và ho có đờm từ hôm qua',
            [
                'original_text' => 'Tôi bị đau họng và ho có đờm từ hôm qua',
                'analysis_mode' => 'smart_matcher',
                'matched_count' => 2,
                'extracted_symptoms' => [
                    ['symptom_id' => 7, 'symptom_code' => 'SYM_DAU_HONG', 'symptom_name' => 'Đau họng'],
                    ['symptom_id' => 8, 'symptom_code' => 'SYM_HO_DOM', 'symptom_name' => 'Ho có đờm'],
                ],
                'recommended_specialty' => [
                    'specialty_id' => 2,
                    'specialty_name' => 'Tai Mũi Họng',
                    'confidence_reason' => 'Khớp nhiều triệu chứng hô hấp trên.',
                ],
            ]
        );

        // Trường hợp chỉ có chuyên khoa gợi ý (chưa khớp triệu chứng từ khóa)
        $this->createAppointment(
            $patient,
            $doctorUser->doctor,
            $schedule2,
            Appointment::STATUS_CHECKED_IN,
            'SC-AI-0002',
            2,
            'Khó chịu trong người',
            [
                'extracted_symptoms' => [],
                'recommended_specialty' => [
                    'specialty_name' => 'Nội tổng quát',
                    'confidence_reason' => 'Gợi ý khám tổng quát ban đầu.',
                ],
            ]
        );

        $response = $this->actingAs($doctorUser)->get(route('doctor.queue.index', ['date' => $today]));

        $response->assertStatus(200)
            ->assertSee('Đau họng')
            ->assertSee('Ho có đờm')
            ->assertSee('Tai Mũi Họng')
            ->assertSee('Khớp nhiều triệu chứng hô hấp trên.')
            ->assertSee('Gợi ý khám tổng quát ban đầu.');
    }

    public function test_doctor_dashboard_shows_exam_started_time_elapsed_duration_and_upcoming_patient(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $patient1 = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patient2 = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();

        try {
            Carbon::setTestNow(Carbon::parse('2026-12-15 14:20:00', 'Asia/Ho_Chi_Minh'));
            $today = Carbon::today()->toDateString();

            $schedule1 = $this->createSchedule($doctorUser->doctor, $today, '14:00:00');
            $schedule2 = $this->createSchedule($doctorUser->doctor, $today, '14:30:00');

            $appt1 = $this->createAppointment(
                $patient1,
                $doctorUser->doctor,
                $schedule1,
                Appointment::STATUS_CHECKED_IN,
                'SC-DASH-0001',
                1
            );
            $this->createAppointment(
                $patient2,
                $doctorUser->doctor,
                $schedule2,
                Appointment::STATUS_CHECKED_IN,
                'SC-DASH-0002',
                2
            );

            $this->actingAs($doctorUser)->post(route('doctor.appointments.start', $appt1))
                ->assertSessionHasNoErrors();

            // Giả lập đã khám được 5 phút 12 giây
            Carbon::setTestNow(Carbon::parse('2026-12-15 14:25:12', 'Asia/Ho_Chi_Minh'));

            $response = $this->actingAs($doctorUser)->get(route('doctor.dashboard'));

            $response->assertStatus(200)
                ->assertSee('Bắt đầu 14:20')
                ->assertSee('05:12')
                ->assertSee('Sắp khám tiếp theo:')
                ->assertSee($patient2->name);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_doctor_dashboard_still_shows_active_in_progress_and_upcoming_appointments_from_other_dates(): void
    {
        $doctorUser = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $patient1 = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $patient2 = User::where('email', 'patient2@smartclinic.vn')->firstOrFail();

        try {
            Carbon::setTestNow(Carbon::parse('2026-12-15 20:18:00', 'Asia/Ho_Chi_Minh'));
            $tomorrow = Carbon::tomorrow()->toDateString(); // 2026-12-16

            $schedule1 = $this->createSchedule($doctorUser->doctor, $tomorrow, '08:00:00');
            $schedule2 = $this->createSchedule($doctorUser->doctor, $tomorrow, '08:30:00');

            // Giả lập ca đang khám thuộc ngày mai (exam_started_at = null -> fallback updated_at 20:18)
            $this->createAppointment(
                $patient1,
                $doctorUser->doctor,
                $schedule1,
                Appointment::STATUS_IN_PROGRESS,
                'SC-20261216-TEST',
                1
            );
            $this->createAppointment(
                $patient2,
                $doctorUser->doctor,
                $schedule2,
                Appointment::STATUS_CHECKED_IN,
                'SC-20261216-NEXT',
                2
            );

            Carbon::setTestNow(Carbon::parse('2026-12-15 20:25:30', 'Asia/Ho_Chi_Minh'));

            $response = $this->actingAs($doctorUser)->get(route('doctor.dashboard'));

            $response->assertStatus(200)
                ->assertSee('SC-20261216-TEST')
                ->assertSee('16/12/2026')
                ->assertSee('Bắt đầu 20:18')
                ->assertSee('07:30')
                ->assertSee('SC-20261216-NEXT')
                ->assertSee('date=2026-12-16', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_doctor_can_transfer_wrong_specialty_patient_to_another_specialty(): void
    {
        $doctorUserA = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail(); // Nội tổng quát
        $doctorUserB = User::where('email', 'bs.levanc@smartclinic.vn')->firstOrFail(); // Tai Mũi Họng
        $doctorUserD = User::where('email', 'bs.phamthid@smartclinic.vn')->firstOrFail(); // Da liễu (không tạo schedule để test Cách 1 linh hoạt)
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $scheduleA = Schedule::create([
            'doctor_id' => $doctorUserA->doctor->doctor_id,
            'clinic_id' => $doctorUserA->doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '08:00:00',
            'end_time' => '08:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_FULL,
            'is_day_off' => false,
        ]);

        $scheduleB = Schedule::create([
            'doctor_id' => $doctorUserB->doctor->doctor_id,
            'clinic_id' => $doctorUserB->doctor->clinic_id,
            'work_date' => $today,
            'start_time' => '08:30:00',
            'end_time' => '09:00:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $appt = $this->createAppointment(
            $patient,
            $doctorUserA->doctor,
            $scheduleA,
            Appointment::STATUS_IN_PROGRESS,
            'SC-XFER-0001',
            1,
            'Đau họng, ho có đờm kéo dài'
        );
        $appt->update(['exam_started_at' => now()]);

        // 1. Bác sĩ A chuyển bệnh nhân sang Tai Mũi Họng (Bác sĩ B có khung giờ trống)
        $res = $this->actingAs($doctorUserA)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserB->doctor->specialty_id,
            'target_doctor_id' => $doctorUserB->doctor->doctor_id,
            'transfer_reason' => 'Bệnh nhân chọn nhầm Nội tổng quát, triệu chứng thuộc Tai Mũi Họng.',
        ]);

        $res->assertSessionHasNoErrors();
        $appt->refresh();

        $this->assertSame($doctorUserB->doctor->doctor_id, $appt->doctor_id);
        $this->assertSame($scheduleB->schedule_id, $appt->schedule_id);
        $this->assertSame(Appointment::STATUS_CHECKED_IN, $appt->status);
        $this->assertNull($appt->exam_started_at);
        $this->assertSame(1, $appt->queue_number);
        $this->assertSame($doctorUserA->doctor->doctor_id, $appt->transferred_from_doctor_id);
        $this->assertNotNull($appt->transferred_at);
        $this->assertSame('Bệnh nhân chọn nhầm Nội tổng quát, triệu chứng thuộc Tai Mũi Họng.', $appt->transfer_reason);
        $this->assertSame(Schedule::STATUS_AVAILABLE, $scheduleA->fresh()->status);
        $this->assertSame(Schedule::STATUS_FULL, $scheduleB->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment.transferred_specialty',
            'target_id' => $appt->appointment_id,
            'actor_id' => $doctorUserA->id,
        ]);

        $this->assertTrue($patient->notifications()->where('data->category', 'appointment_transferred')->exists());
        $this->assertTrue($doctorUserB->notifications()->where('data->category', 'appointment_transferred')->exists());

        // Không còn trong danh sách hàng đợi của Bác sĩ A, xuất hiện ở hàng đợi Bác sĩ B kèm nhãn chuyển khoa
        $this->actingAs($doctorUserA)->get(route('doctor.queue.index', ['date' => $today]))
            ->assertOk()
            ->assertViewHas('appointments', fn ($list) => $list->where('appointment_code', 'SC-XFER-0001')->isEmpty());

        $this->actingAs($doctorUserB)->get(route('doctor.queue.index', ['date' => $today]))
            ->assertOk()
            ->assertViewHas('appointments', fn ($list) => $list->where('appointment_code', 'SC-XFER-0001')->isNotEmpty())
            ->assertSee('SC-XFER-0001')
            ->assertSee('Chuyển từ Nội tổng quát');

        // 2. Cách 1 linh hoạt: Bác sĩ B chuyển tiếp sang Da liễu (Bác sĩ D không có lịch trống trong ngày vẫn chuyển được vào hàng đợi)
        $resFlexible = $this->actingAs($doctorUserB)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserD->doctor->specialty_id,
            'transfer_reason' => 'Phát hiện thêm phát ban ngoài da cần khám Da liễu.',
        ]);

        $resFlexible->assertSessionHasNoErrors();
        $appt->refresh();
        $this->assertSame($doctorUserD->doctor->doctor_id, $appt->doctor_id);
        $this->assertSame(Appointment::STATUS_CHECKED_IN, $appt->status);
        $this->assertSame(1, $appt->queue_number);
    }

    public function test_transfer_specialty_enforces_authorization_status_and_specialty_validation(): void
    {
        $doctorUserA = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctorUserB = User::where('email', 'bs.levanc@smartclinic.vn')->firstOrFail();
        $receptionist = User::where('email', 'receptionist@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $scheduleA = $this->createSchedule($doctorUserA->doctor, $today, '15:00:00');
        $appt = $this->createAppointment(
            $patient,
            $doctorUserA->doctor,
            $scheduleA,
            Appointment::STATUS_CHECKED_IN,
            'SC-XFER-ERR1',
            1
        );

        // Bác sĩ khác, Lễ tân, Bệnh nhân bị chặn 403
        $this->actingAs($doctorUserB)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserB->doctor->specialty_id,
            'transfer_reason' => 'Cố tình chuyển hộ',
        ])->assertForbidden();

        $this->actingAs($receptionist)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserB->doctor->specialty_id,
            'transfer_reason' => 'Lễ tân không có quyền chuyển',
        ])->assertForbidden();

        $this->actingAs($patient)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserB->doctor->specialty_id,
            'transfer_reason' => 'Bệnh nhân không có quyền chuyển',
        ])->assertForbidden();

        // Không được chuyển sang chính chuyên khoa hiện tại
        $this->actingAs($doctorUserA)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserA->doctor->specialty_id,
            'transfer_reason' => 'Chuyển trùng khoa',
        ])->assertSessionHasErrors('target_specialty_id');

        // Không được chuyển khi ca đã hoàn thành
        $appt->update(['status' => Appointment::STATUS_COMPLETED]);
        $this->actingAs($doctorUserA)->post(route('doctor.appointments.transfer', $appt), [
            'target_specialty_id' => $doctorUserB->doctor->specialty_id,
            'transfer_reason' => 'Đã khám xong',
        ])->assertSessionHasErrors('appointment');
    }

    public function test_doctor_dashboard_supports_direct_detail_complete_and_transfer_actions_in_place(): void
    {
        $doctorUserA = User::where('email', 'bs.nguyenvana@smartclinic.vn')->firstOrFail();
        $doctorUserB = User::where('email', 'bs.levanc@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $today = Carbon::today()->toDateString();

        $schedule = $this->createSchedule($doctorUserA->doctor, $today, '16:00:00');
        $appt = $this->createAppointment(
            $patient,
            $doctorUserA->doctor,
            $schedule,
            Appointment::STATUS_IN_PROGRESS,
            'SC-DASH-ACT1',
            1,
            'Đau họng và ho có đờm',
            [
                'extracted_symptoms' => [['symptom_name' => 'Đau họng']],
                'recommended_specialty' => ['specialty_name' => 'Tai Mũi Họng'],
            ]
        );
        $appt->update(['exam_started_at' => now()]);

        $dashboard = $this->actingAs($doctorUserA)->get(route('doctor.dashboard'));

        $dashboard->assertOk()
            ->assertViewHas('modalPayloads', fn ($payloads) => isset($payloads[$appt->appointment_id]))
            ->assertViewHas('transferSpecialties', fn ($list) => ! empty($list))
            ->assertSee('Hoàn tất &amp; Ghi kết quả', false)
            ->assertSee('Chuyển khoa')
            ->assertSee('dashboard-transfer-specialty-id')
            ->assertSee('dashboard-examination-note');

        // Thao tác chuyển khoa trực tiếp từ Dashboard -> quay lại Dashboard với thông báo thành công
        $transferRes = $this->actingAs($doctorUserA)
            ->from(route('doctor.dashboard'))
            ->post(route('doctor.appointments.transfer', $appt), [
                'target_specialty_id' => $doctorUserB->doctor->specialty_id,
                'transfer_reason' => 'Chuyển thẳng từ màn hình tổng quát sang Tai Mũi Họng.',
            ]);

        $transferRes->assertRedirect(route('doctor.dashboard'))
            ->assertSessionHas('success');
        $this->assertSame($doctorUserB->doctor->doctor_id, $appt->fresh()->doctor_id);
    }
}
