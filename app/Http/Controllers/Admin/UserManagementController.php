<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AdminUserService $userService
    ) {}

    /**
     * Màn hình Quản lý Tài khoản & Phân quyền (UC_A01).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role_id' => ['nullable', 'integer', 'exists:roles,role_id'],
            'status' => ['nullable', 'string', 'in:all,active,locked'],
        ]);

        $users = $this->userService->listUsers($validated);
        $roles = Role::orderBy('role_id')->get();

        return view('admin.users', [
            'users' => $users,
            'roles' => $roles,
            'search' => $validated['search'] ?? '',
            'selectedRoleId' => $validated['role_id'] ?? null,
            'selectedStatus' => $validated['status'] ?? 'all',
        ]);
    }

    /**
     * Tạo tài khoản mới (Lễ tân, Quản trị viên, Bệnh nhân) (UC_A01).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role_id' => ['required', 'integer', 'exists:roles,role_id'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên người dùng.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.unique' => 'Email này đã tồn tại trong hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu khởi tạo.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'role_id.required' => 'Vui lòng chọn vai trò.',
        ]);

        $created = $this->userService->createUser($request->user(), $validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Đã tạo tài khoản \"{$created->name}\" ({$created->role?->role_name}) thành công.");
    }

    /**
     * Cập nhật vai trò tài khoản (UC_A01).
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,role_id'],
        ]);

        $updated = $this->userService->updateRole($request->user(), $user, (int) $validated['role_id']);

        return redirect()
            ->back()
            ->with('success', "Đã cập nhật vai trò của \"{$updated->name}\" thành {$updated->role?->role_name}.");
    }

    /**
     * Khóa / Mở khóa tài khoản (UC_A01).
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $updated = $this->userService->toggleActive($request->user(), $user);

        $stateLabel = $updated->is_active ? 'Đã mở khóa' : 'Đã khóa';

        return redirect()
            ->back()
            ->with('success', "{$stateLabel} tài khoản \"{$updated->name}\" ({$updated->email}).");
    }

    /**
     * Đặt lại mật khẩu người dùng về mặc định 123456 (UC_A01).
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $updated = $this->userService->resetPassword($request->user(), $user);

        return redirect()
            ->back()
            ->with('success', "Đã đặt lại mật khẩu cho \"{$updated->name}\" ({$updated->email}) thành: ".AdminUserService::DEFAULT_RESET_PASSWORD);
    }
}
