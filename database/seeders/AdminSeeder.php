<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Khởi tạo duy nhất tài khoản Quản trị viên mặc định khi cài mới từ Git.
     */
    public function run(): void
    {
        $adminRole = Role::where('role_name', Role::ROLE_ADMIN)->first();

        User::firstOrCreate(
            ['email' => 'admin@smartclinic.vn'],
            [
                'role_id' => $adminRole?->role_id,
                'name' => 'Quản trị viên Hệ thống',
                'password' => Hash::make('password'),
                'cccd' => '038090000001',
                'phone' => '0987654321',
                'dob' => '1990-01-01',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
