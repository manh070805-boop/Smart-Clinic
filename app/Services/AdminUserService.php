<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminUserService
{
    // shortcut: mật khẩu đặt lại cố định 123456 phục vụ demo đồ án — khi lên production cần đổi sang sinh ngẫu nhiên và bắt buộc đổi ở lần đăng nhập đầu
    public const DEFAULT_RESET_PASSWORD = '123456';

    /**
     * Danh sách tài khoản có phân trang, lọc theo vai trò / trạng thái / từ khóa (UC_A01).
     *
     * @param  array{search?: string|null, role_id?: int|string|null, status?: string|null}  $filters
     */
    public function listUsers(array $filters = []): LengthAwarePaginator
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $roleId = ! empty($filters['role_id']) ? (int) $filters['role_id'] : null;
        $status = isset($filters['status']) ? trim((string) $filters['status']) : 'all';

        $query = User::with(['role', 'doctor.specialty', 'doctor.clinic']);

        if ($roleId) {
            $query->where('role_id', $roleId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'locked') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    /**
     * Tạo mới tài khoản người dùng (Lễ tân, Quản trị viên hoặc Bệnh nhân) (UC_A01).
     *
     * @param  array{name: string, email: string, password: string, role_id: int, phone?: string|null}  $data
     */
    public function createUser(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data) {
            $role = Role::where('role_id', $data['role_id'])->firstOrFail();

            if ($role->role_name === Role::ROLE_DOCTOR) {
                throw ValidationException::withMessages([
                    'role_id' => 'Vui lòng tạo tài khoản Bác sĩ tại mục Danh Mục Y Tế để gắn đầy đủ chuyên khoa và cơ sở khám.',
                ]);
            }

            $user = User::create([
                'role_id' => $role->role_id,
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
                'is_active' => true,
            ]);

            AuditLogService::record(
                action: 'user.created',
                targetType: 'User',
                targetId: $user->id,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role->role_name,
                    'is_active' => true,
                ],
                note: "Tạo tài khoản {$user->email} với vai trò {$role->role_name}.",
                actor: $actor
            );

            return $user->load('role');
        });
    }

    /**
     * Cập nhật vai trò tài khoản (UC_A01, SC02).
     * Chặn tự hạ quyền Admin đang đăng nhập và chặn mất Admin hoạt động cuối cùng.
     */
    public function updateRole(User $actor, User $target, int $newRoleId): User
    {
        return DB::transaction(function () use ($actor, $target, $newRoleId) {
            /** @var User $lockedTarget */
            $lockedTarget = User::with(['role', 'doctor'])->where('id', $target->id)->lockForUpdate()->firstOrFail();
            $newRole = Role::where('role_id', $newRoleId)->firstOrFail();

            if ((int) $lockedTarget->id === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'role_id' => 'Không thể tự thay đổi vai trò của chính tài khoản Quản trị viên đang đăng nhập.',
                ]);
            }

            if ((int) $lockedTarget->role_id === (int) $newRole->role_id) {
                return $lockedTarget;
            }

            $oldRoleName = $lockedTarget->role?->role_name;

            if ($oldRoleName === Role::ROLE_ADMIN && $newRole->role_name !== Role::ROLE_ADMIN) {
                $this->ensureAnotherActiveAdminExists($lockedTarget->id);
            }

            if ($oldRoleName === Role::ROLE_DOCTOR && $newRole->role_name !== Role::ROLE_DOCTOR && $lockedTarget->doctor) {
                $hasActiveAppointments = Appointment::where('doctor_id', $lockedTarget->doctor->doctor_id)
                    ->active()
                    ->exists();

                if ($hasActiveAppointments) {
                    throw ValidationException::withMessages([
                        'role_id' => 'Không thể đổi vai trò của Bác sĩ đang có lịch hẹn chưa hoàn tất.',
                    ]);
                }
            }

            $lockedTarget->update(['role_id' => $newRole->role_id]);

            AuditLogService::record(
                action: 'user.role_updated',
                targetType: 'User',
                targetId: $lockedTarget->id,
                oldValues: ['role' => $oldRoleName],
                newValues: ['role' => $newRole->role_name],
                note: "Đổi vai trò tài khoản {$lockedTarget->email}: {$oldRoleName} → {$newRole->role_name}.",
                actor: $actor
            );

            return $lockedTarget->fresh(['role', 'doctor.specialty']);
        });
    }

    /**
     * Khóa hoặc mở khóa tài khoản (UC_A01).
     * Chặn tự khóa chính mình và chặn khóa Quản trị viên hoạt động cuối cùng.
     */
    public function toggleActive(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target) {
            /** @var User $lockedTarget */
            $lockedTarget = User::with('role')->where('id', $target->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedTarget->id === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'user' => 'Không thể tự khóa tài khoản Quản trị viên đang đăng nhập.',
                ]);
            }

            $oldActive = (bool) $lockedTarget->is_active;
            $newActive = ! $oldActive;

            if (! $newActive && $lockedTarget->role?->role_name === Role::ROLE_ADMIN) {
                $this->ensureAnotherActiveAdminExists($lockedTarget->id);
            }

            $lockedTarget->update(['is_active' => $newActive]);

            AuditLogService::record(
                action: 'user.status_toggled',
                targetType: 'User',
                targetId: $lockedTarget->id,
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => $newActive],
                note: ($newActive ? 'Mở khóa' : 'Khóa')." tài khoản {$lockedTarget->email}.",
                actor: $actor
            );

            return $lockedTarget->fresh('role');
        });
    }

    /**
     * Đặt lại mật khẩu tài khoản người dùng về mật khẩu mặc định (UC_A01, SC02).
     * Vẫn băm 1 chiều bằng bcrypt và không lưu giá trị mật khẩu vào audit_logs.
     */
    public function resetPassword(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target) {
            /** @var User $lockedTarget */
            $lockedTarget = User::where('id', $target->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedTarget->id === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'user' => 'Vui lòng đổi mật khẩu tài khoản của chính bạn tại trang Hồ sơ cá nhân.',
                ]);
            }

            $lockedTarget->update([
                'password' => Hash::make(self::DEFAULT_RESET_PASSWORD),
            ]);

            AuditLogService::record(
                action: 'user.password_reset',
                targetType: 'User',
                targetId: $lockedTarget->id,
                note: "Đặt lại mật khẩu về mặc định cho tài khoản {$lockedTarget->email}.",
                actor: $actor
            );

            return $lockedTarget->fresh('role');
        });
    }

    private function ensureAnotherActiveAdminExists(int $excludingUserId): void
    {
        $otherActiveAdmins = User::where('id', '!=', $excludingUserId)
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('role_name', Role::ROLE_ADMIN))
            ->count();

        if ($otherActiveAdmins === 0) {
            throw ValidationException::withMessages([
                'user' => 'Hệ thống phải duy trì ít nhất một Quản trị viên đang hoạt động.',
            ]);
        }
    }
}
