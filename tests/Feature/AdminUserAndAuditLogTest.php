<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\Symptom;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SpecialtySeeder;
use Database\Seeders\SymptomSeeder;
use Database\Seeders\UserAndDoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminUserAndAuditLogTest extends TestCase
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

    public function test_admin_can_create_user_change_role_and_audit_log_is_recorded(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $receptionistRole = Role::where('role_name', Role::ROLE_RECEPTIONIST)->firstOrFail();
        $patientRole = Role::where('role_name', Role::ROLE_PATIENT)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('admin@smartclinic.vn');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Lễ Tân Mới',
            'email' => 'letan.moi@smartclinic.vn',
            'password' => 'secret123',
            'role_id' => $receptionistRole->role_id,
            'phone' => '0911223344',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'letan.moi@smartclinic.vn')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertEquals($receptionistRole->role_id, $created->role_id);

        $createLog = AuditLog::where('action', 'user.created')->where('target_id', $created->id)->first();
        $this->assertNotNull($createLog);
        $this->assertArrayNotHasKey('password', $createLog->new_values ?? []);

        $this->actingAs($admin)->patch(route('admin.users.role.update', $created), [
            'role_id' => $patientRole->role_id,
        ])->assertSessionHasNoErrors();

        $this->assertEquals($patientRole->role_id, $created->fresh()->role_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.role_updated',
            'target_type' => 'User',
            'target_id' => $created->id,
            'actor_id' => $admin->id,
        ]);
    }

    public function test_admin_cannot_self_lock_or_self_demote(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $patientRole = Role::where('role_name', Role::ROLE_PATIENT)->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.users.role.update', $admin), [
            'role_id' => $patientRole->role_id,
        ])->assertSessionHasErrors(['role_id']);

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $admin))
            ->assertSessionHasErrors(['user']);

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_locked_user_cannot_login_and_is_blocked_by_role_middleware(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $patient))
            ->assertSessionHasNoErrors();

        $this->assertFalse($patient->fresh()->is_active);

        // Đăng xuất phiên Admin trước khi thử đăng nhập bằng tài khoản bị khóa
        auth()->logout();

        // Chặn đăng nhập mới và hiển thị đúng thông báo tiếng Việt tài khoản bị khóa
        $this->post('/login', [
            'email' => $patient->email,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'Tài khoản của bạn đã bị khóa bởi Quản trị viên. Vui lòng liên hệ phòng khám để được hỗ trợ.',
        ]);

        $this->assertGuest();

        // Chặn ngay phiên đang mở trên route có RoleMiddleware
        $this->actingAs($patient->fresh())
            ->getJson(route('patient.appointments.index'))
            ->assertStatus(403);
    }

    public function test_admin_clinic_crud_and_specialty_symptom_delete_guard(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.catalog.clinics.store'), [
            'clinic_name' => 'Cơ sở 2 - Cầu Giấy',
            'address' => '123 Cầu Giấy, Hà Nội',
            'phone' => '02439998888',
        ])->assertRedirect(route('admin.catalog.index', ['tab' => 'clinics']));

        $clinic = Clinic::where('clinic_name', 'Cơ sở 2 - Cầu Giấy')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.catalog.clinics.update', $clinic), [
            'clinic_name' => 'Cơ sở 2 - Mỹ Đình',
            'address' => '45 Lê Đức Thọ, Hà Nội',
            'phone' => '02439997777',
        ])->assertRedirect(route('admin.catalog.index', ['tab' => 'clinics']));

        $this->assertEquals('Cơ sở 2 - Mỹ Đình', $clinic->fresh()->clinic_name);

        $this->actingAs($admin)->delete(route('admin.catalog.clinics.destroy', $clinic))
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'clinics']));

        $this->assertDatabaseMissing('clinics', ['clinic_id' => $clinic->clinic_id]);

        // Không được xóa phòng khám đã có bác sĩ liên kết
        $usedClinic = Clinic::firstOrFail();
        $this->actingAs($admin)->delete(route('admin.catalog.clinics.destroy', $usedClinic))
            ->assertSessionHasErrors(['clinic']);

        // Không được xóa chuyên khoa không có bác sĩ nhưng đang có triệu chứng liên kết
        $emptySpecialty = Specialty::create(['specialty_name' => 'Chuyên khoa Test', 'description' => 'Test']);
        Symptom::create([
            'symptom_code' => 'SYM_TEST_GUARD',
            'symptom_name' => 'Triệu chứng test',
            'specialty_id' => $emptySpecialty->specialty_id,
        ]);

        $this->actingAs($admin)->delete(route('admin.catalog.specialties.destroy', $emptySpecialty))
            ->assertSessionHasErrors(['specialty']);
    }

    public function test_core_appointment_actions_write_audit_logs_and_non_admin_is_forbidden(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();
        $doctor = Doctor::firstOrFail();

        // PQ09: Bệnh nhân không được truy cập Quản lý tài khoản hay Nhật ký hệ thống
        $this->actingAs($patient)->get(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($patient)->get(route('admin.audit-logs.index'))->assertStatus(403);

        $schedule = Schedule::create([
            'doctor_id' => $doctor->doctor_id,
            'clinic_id' => $doctor->clinic_id,
            'work_date' => Carbon::tomorrow()->addDays(3)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_patients' => 1,
            'status' => Schedule::STATUS_AVAILABLE,
            'is_day_off' => false,
        ]);

        $this->actingAs($patient)->post(route('patient.booking.store'), [
            'schedule_id' => $schedule->schedule_id,
            'symptom_description' => 'Đau họng nhẹ',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment.booked',
            'target_type' => 'Appointment',
            'actor_id' => $patient->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['action' => 'appointment.booked']))
            ->assertStatus(200)
            ->assertSee('Đặt lịch khám');
    }

    public function test_admin_can_reset_user_password_to_default_and_cannot_self_reset(): void
    {
        $admin = User::where('email', 'admin@smartclinic.vn')->firstOrFail();
        $patient = User::where('email', 'patient1@smartclinic.vn')->firstOrFail();

        // Chặn Admin tự reset chính mình tại đây
        $this->actingAs($admin)
            ->patch(route('admin.users.reset-password', $admin))
            ->assertSessionHasErrors(['user']);

        // Đặt lại mật khẩu cho bệnh nhân về 123456
        $this->actingAs($admin)
            ->patch(route('admin.users.reset-password', $patient))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_reset',
            'target_type' => 'User',
            'target_id' => $patient->id,
            'actor_id' => $admin->id,
        ]);

        // Đăng xuất Admin và đăng nhập bằng mật khẩu mới 123456 thành công
        auth()->logout();

        $this->post('/login', [
            'email' => $patient->email,
            'password' => '123456',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($patient->fresh());
    }
}
