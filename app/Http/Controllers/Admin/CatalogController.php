<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\Symptom;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Màn hình Quản lý Danh mục Y tế: Chuyên khoa, Phòng khám, Bác sĩ, Triệu chứng (UC_A02, PQ10).
     */
    public function index(Request $request): View
    {
        $activeTab = in_array($request->query('tab'), ['specialties', 'clinics', 'doctors', 'symptoms'], true)
            ? (string) $request->query('tab')
            : 'specialties';

        return view('admin.catalog', [
            'activeTab' => $activeTab,
            'specialties' => Specialty::withCount(['doctors', 'symptoms'])->orderBy('specialty_id')->get(),
            'doctors' => Doctor::with(['user', 'specialty', 'clinic'])->orderBy('doctor_id')->get(),
            'symptoms' => Symptom::with('specialty')->orderBy('symptom_id')->get(),
            'clinics' => Clinic::withCount(['doctors', 'schedules'])->orderBy('clinic_id')->get(),
        ]);
    }

    /**
     * Thêm Chuyên khoa mới.
     */
    public function storeSpecialty(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'specialty_name' => ['required', 'string', 'max:100', 'unique:specialties,specialty_name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'specialty_name.required' => 'Vui lòng nhập tên chuyên khoa.',
            'specialty_name.unique' => 'Tên chuyên khoa đã tồn tại.',
        ]);

        Specialty::create($validated);

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'specialties'])
            ->with('success', "Đã thêm chuyên khoa \"{$validated['specialty_name']}\" thành công.");
    }

    /**
     * Xóa Chuyên khoa (chặn nếu vẫn còn bác sĩ hoặc triệu chứng liên kết).
     */
    public function destroySpecialty(Specialty $specialty): RedirectResponse
    {
        if ($specialty->doctors()->exists()) {
            return redirect()
                ->route('admin.catalog.index', ['tab' => 'specialties'])
                ->withErrors(['specialty' => "Không thể xóa chuyên khoa \"{$specialty->specialty_name}\" vì đang có bác sĩ trực thuộc."]);
        }

        if ($specialty->symptoms()->exists()) {
            return redirect()
                ->route('admin.catalog.index', ['tab' => 'specialties'])
                ->withErrors(['specialty' => "Không thể xóa chuyên khoa \"{$specialty->specialty_name}\" vì đang có triệu chứng AI liên kết."]);
        }

        $name = $specialty->specialty_name;
        $specialty->delete();

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'specialties'])
            ->with('success', "Đã xóa chuyên khoa \"{$name}\".");
    }

    /**
     * Thêm Cơ sở / Phòng khám mới (UC_A02).
     */
    public function storeClinic(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_name' => ['required', 'string', 'max:100', 'unique:clinics,clinic_name'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:15'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'clinic_name.required' => 'Vui lòng nhập tên phòng khám / cơ sở.',
            'clinic_name.unique' => 'Tên phòng khám đã tồn tại.',
            'address.required' => 'Vui lòng nhập địa chỉ phòng khám.',
        ]);

        $clinic = Clinic::create([
            'clinic_name' => trim($validated['clinic_name']),
            'address' => trim($validated['address']),
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'description' => $validated['description'] ?? null,
        ]);

        AuditLogService::record(
            action: 'clinic.created',
            targetType: 'Clinic',
            targetId: $clinic->clinic_id,
            newValues: ['clinic_name' => $clinic->clinic_name, 'address' => $clinic->address],
            note: "Thêm phòng khám \"{$clinic->clinic_name}\".",
            actor: $request->user()
        );

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'clinics'])
            ->with('success', "Đã thêm phòng khám \"{$clinic->clinic_name}\" thành công.");
    }

    /**
     * Cập nhật thông tin Phòng khám (UC_A02).
     */
    public function updateClinic(Request $request, Clinic $clinic): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_name' => ['required', 'string', 'max:100', 'unique:clinics,clinic_name,'.$clinic->clinic_id.',clinic_id'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:15'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'clinic_name.required' => 'Vui lòng nhập tên phòng khám / cơ sở.',
            'clinic_name.unique' => 'Tên phòng khám đã tồn tại.',
            'address.required' => 'Vui lòng nhập địa chỉ phòng khám.',
        ]);

        $oldValues = ['clinic_name' => $clinic->clinic_name, 'address' => $clinic->address, 'phone' => $clinic->phone];

        $clinic->update([
            'clinic_name' => trim($validated['clinic_name']),
            'address' => trim($validated['address']),
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'description' => $validated['description'] ?? null,
        ]);

        AuditLogService::record(
            action: 'clinic.updated',
            targetType: 'Clinic',
            targetId: $clinic->clinic_id,
            oldValues: $oldValues,
            newValues: ['clinic_name' => $clinic->clinic_name, 'address' => $clinic->address, 'phone' => $clinic->phone],
            note: "Cập nhật phòng khám \"{$clinic->clinic_name}\".",
            actor: $request->user()
        );

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'clinics'])
            ->with('success', "Đã cập nhật phòng khám \"{$clinic->clinic_name}\".");
    }

    /**
     * Xóa Phòng khám (chặn nếu đang có bác sĩ hoặc lịch trực liên kết).
     */
    public function destroyClinic(Request $request, Clinic $clinic): RedirectResponse
    {
        if ($clinic->doctors()->exists() || $clinic->schedules()->exists()) {
            return redirect()
                ->route('admin.catalog.index', ['tab' => 'clinics'])
                ->withErrors(['clinic' => "Không thể xóa phòng khám \"{$clinic->clinic_name}\" vì đang có bác sĩ hoặc lịch trực liên kết."]);
        }

        $clinicId = $clinic->clinic_id;
        $name = $clinic->clinic_name;
        $clinic->delete();

        AuditLogService::record(
            action: 'clinic.deleted',
            targetType: 'Clinic',
            targetId: $clinicId,
            oldValues: ['clinic_name' => $name],
            note: "Xóa phòng khám \"{$name}\".",
            actor: $request->user()
        );

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'clinics'])
            ->with('success', "Đã xóa phòng khám \"{$name}\".");
    }

    /**
     * Thêm Triệu chứng mới gắn vào chuyên khoa (phục vụ AI Matcher).
     */
    public function storeSymptom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'symptom_code' => ['required', 'string', 'max:50', 'unique:symptoms,symptom_code'],
            'symptom_name' => ['required', 'string', 'max:150'],
            'specialty_id' => ['required', 'integer', 'exists:specialties,specialty_id'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'symptom_code.required' => 'Vui lòng nhập mã triệu chứng.',
            'symptom_code.unique' => 'Mã triệu chứng đã tồn tại.',
            'symptom_name.required' => 'Vui lòng nhập tên triệu chứng.',
            'specialty_id.required' => 'Vui lòng chọn chuyên khoa liên kết.',
        ]);

        Symptom::create([
            'symptom_code' => strtoupper(trim($validated['symptom_code'])),
            'symptom_name' => trim($validated['symptom_name']),
            'specialty_id' => $validated['specialty_id'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'symptoms'])
            ->with('success', "Đã thêm triệu chứng \"{$validated['symptom_name']}\" thành công.");
    }

    /**
     * Xóa Triệu chứng.
     */
    public function destroySymptom(Symptom $symptom): RedirectResponse
    {
        $name = $symptom->symptom_name;
        $symptom->delete();

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'symptoms'])
            ->with('success', "Đã xóa triệu chứng \"{$name}\".");
    }

    /**
     * Tạo mới tài khoản & hồ sơ chuyên môn Bác sĩ (UC_A01, UC_A02).
     */
    public function storeDoctor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:20'],
            'specialty_id' => ['required', 'integer', 'exists:specialties,specialty_id'],
            'clinic_id' => ['required', 'integer', 'exists:clinics,clinic_id'],
            'degree' => ['nullable', 'string', 'max:100'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên bác sĩ.',
            'email.required' => 'Vui lòng nhập email đăng nhập.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu khởi tạo.',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $doctorRole = Role::where('role_name', Role::ROLE_DOCTOR)->firstOrFail();

            $user = User::create([
                'role_id' => $doctorRole->role_id,
                'name' => trim($validated['name']),
                'email' => trim($validated['email']),
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            Doctor::create([
                'user_id' => $user->id,
                'specialty_id' => $validated['specialty_id'],
                'clinic_id' => $validated['clinic_id'],
                'degree' => $validated['degree'] ?? 'Bác sĩ',
                'experience_years' => $validated['experience_years'] ?? 1,
                'bio' => $validated['bio'] ?? null,
            ]);

            AuditLogService::record(
                action: 'user.created',
                targetType: 'User',
                targetId: $user->id,
                newValues: ['name' => $user->name, 'email' => $user->email, 'role' => Role::ROLE_DOCTOR],
                note: "Tạo hồ sơ bác sĩ {$user->name} ({$user->email}).",
                actor: $request->user()
            );
        });

        return redirect()
            ->route('admin.catalog.index', ['tab' => 'doctors'])
            ->with('success', "Đã tạo hồ sơ bác sĩ \"{$validated['name']}\" thành công.");
    }
}
