<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center p-2 bg-indigo-100 text-indigo-700 rounded-xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z">
                        </path>
                    </svg>
                </span>
                <span>Quản Lý Tài Khoản & Phân Quyền <span class="text-sm font-semibold text-indigo-600">(UC_A01)</span></span>
            </h2>
            <a href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 shadow-xs transition whitespace-nowrap">
                &larr; Trang Quản Trị
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ showCreateForm: @js($errors->hasAny(['name', 'email', 'password', 'role_id', 'phone'])) }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

            @if (session('success'))
                <div role="status"
                    class="flex items-start gap-3 p-4 bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-xl text-sm shadow-xs">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert"
                    class="flex items-start gap-3 p-4 bg-rose-50 border border-rose-200 text-rose-900 rounded-xl text-sm shadow-xs">
                    <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Thanh công cụ: Tìm kiếm / Lọc + Nút mở Form tạo tài khoản -->
            <div class="bg-white p-4 rounded-xl shadow-xs border border-gray-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <form method="GET" action="{{ route('admin.users.index') }}"
                    class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <div class="sm:col-span-5">
                        <label for="filter-search" class="sr-only">Tìm kiếm người dùng</label>
                        <input id="filter-search" type="text" name="search" value="{{ $search }}"
                            placeholder="Tìm theo họ tên, email, SĐT..."
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="filter-role" class="sr-only">Lọc theo vai trò</label>
                        <select id="filter-role" name="role_id"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Tất cả vai trò</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->role_id }}" @selected($selectedRoleId == $role->role_id)>
                                    {{ ucfirst($role->role_name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="filter-status" class="sr-only">Lọc theo trạng thái</label>
                        <select id="filter-status" name="status"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="all" @selected($selectedStatus === 'all')>Mọi trạng thái</option>
                            <option value="active" @selected($selectedStatus === 'active')>Hoạt động</option>
                            <option value="locked" @selected($selectedStatus === 'locked')>Đã khóa</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 flex gap-2">
                        <button type="submit"
                            class="flex-1 h-10 px-4 bg-gray-900 hover:bg-gray-800 text-white text-sm font-semibold rounded-lg transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-1 whitespace-nowrap">
                            Lọc
                        </button>
                        @if ($search !== '' || $selectedRoleId || $selectedStatus !== 'all')
                            <a href="{{ route('admin.users.index') }}" title="Xóa bộ lọc"
                                class="inline-flex items-center justify-center h-10 px-3 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition whitespace-nowrap">
                                Xóa
                            </a>
                        @endif
                    </div>
                </form>

                <div class="flex items-center gap-2 shrink-0 lg:border-l lg:border-gray-200 lg:pl-3">
                    <button type="button" @click="showCreateForm = !showCreateForm"
                        :aria-expanded="showCreateForm"
                        class="inline-flex items-center justify-center gap-1.5 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-xs transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-1 whitespace-nowrap w-full sm:w-auto">
                        <svg class="w-4 h-4 shrink-0 transition-transform" :class="{ 'rotate-45': showCreateForm }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span x-text="showCreateForm ? 'Đóng biểu mẫu' : 'Tạo tài khoản mới'">Tạo tài khoản mới</span>
                    </button>
                </div>
            </div>

            <!-- Form tạo tài khoản mới (đóng/mở gọn để bảng luôn rộng 100%) -->
            <div x-show="showCreateForm" x-transition style="display: none;"
                class="bg-white p-6 rounded-xl shadow-xs border border-indigo-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-4 border-b border-gray-100">
                    <div>
                        <h3 class="font-bold text-base text-gray-900">Tạo Tài Khoản Mới</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Tạo nhanh tài khoản Lễ tân, Quản trị viên hoặc Bệnh nhân.
                            Tài khoản Bác sĩ vui lòng tạo tại <a href="{{ route('admin.catalog.index', ['tab' => 'doctors']) }}" class="text-indigo-600 font-semibold hover:underline">Danh Mục Y Tế</a> để gắn chuyên khoa & cơ sở.
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
                    @csrf
                    <div class="md:col-span-2">
                        <label for="create-name" class="block text-xs font-semibold text-gray-700 mb-1">Họ tên <span class="text-rose-500">*</span></label>
                        <input id="create-name" type="text" name="name" value="{{ old('name') }}" required placeholder="VD: Nguyễn Thị Lễ Tân"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2">
                        <label for="create-email" class="block text-xs font-semibold text-gray-700 mb-1">Email đăng nhập <span class="text-rose-500">*</span></label>
                        <input id="create-email" type="email" name="email" value="{{ old('email') }}" required placeholder="letan2@smartclinic.vn"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2">
                        <label for="create-password" class="block text-xs font-semibold text-gray-700 mb-1">Mật khẩu khởi tạo <span class="text-rose-500">*</span></label>
                        <input id="create-password" type="password" name="password" required minlength="6" placeholder="Tối thiểu 6 ký tự"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2">
                        <label for="create-role" class="block text-xs font-semibold text-gray-700 mb-1">Vai trò <span class="text-rose-500">*</span></label>
                        <select id="create-role" name="role_id" required
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($roles as $role)
                                @if ($role->role_name !== \App\Models\Role::ROLE_DOCTOR)
                                    <option value="{{ $role->role_id }}" @selected(old('role_id') == $role->role_id)>
                                        {{ ucfirst($role->role_name) }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="create-phone" class="block text-xs font-semibold text-gray-700 mb-1">Số điện thoại</label>
                        <input id="create-phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="0901234567"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2 flex gap-2">
                        <button type="submit"
                            class="flex-1 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-xs transition">
                            + Lưu tài khoản
                        </button>
                        <button type="button" @click="showCreateForm = false"
                            class="h-10 px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition">
                            Hủy
                        </button>
                    </div>
                </form>
            </div>

            <!-- Bảng danh sách tài khoản (Full-width thoáng, không vỡ badge) -->
            <div class="bg-white rounded-xl shadow-xs border border-gray-200/80 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between bg-gray-50/60">
                    <span class="text-sm font-semibold text-gray-700">
                        Danh sách tài khoản <span class="text-gray-400 font-normal">({{ $users->total() }} tài khoản)</span>
                    </span>
                    <span class="text-xs text-gray-500 hidden sm:inline">
                        Nhấn <strong>Chi tiết</strong> để xem đầy đủ hồ sơ CCCD, ngày sinh & thông tin bác sĩ
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Người dùng</th>
                                <th class="px-5 py-3.5 text-left whitespace-nowrap">Vai trò</th>
                                <th class="px-5 py-3.5 text-center whitespace-nowrap">Trạng thái</th>
                                <th class="px-5 py-3.5 text-right whitespace-nowrap">Thao tác</th>
                            </tr>
                        </thead>

                        @forelse ($users as $item)
                            @php
                                $isSelf = (int) $item->id === (int) Auth::id();
                                $roleKey = strtolower((string) $item->role?->role_name);
                                $initials = mb_strtoupper(mb_substr(trim((string) $item->name), 0, 1));
                            @endphp
                            <tbody x-data="{ showDetail: false }" class="divide-y divide-gray-100 border-t border-gray-100">
                                <tr class="hover:bg-slate-50/70 transition">
                                    <!-- Người dùng -->
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div @class([
                                                'w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm shrink-0',
                                                'bg-purple-100 text-purple-700' => $roleKey === 'admin',
                                                'bg-emerald-100 text-emerald-700' => $roleKey === 'doctor',
                                                'bg-sky-100 text-sky-700' => $roleKey === 'receptionist',
                                                'bg-slate-100 text-slate-700' => ! in_array($roleKey, ['admin', 'doctor', 'receptionist'], true),
                                            ])>
                                                {{ $initials }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-bold text-gray-900">{{ $item->name }}</span>
                                                    @if ($isSelf)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700 whitespace-nowrap">
                                                            Bạn
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-gray-500 break-words">{{ $item->email }}</div>
                                                @if ($item->phone)
                                                    <div class="text-xs text-gray-400">{{ $item->phone }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Vai trò -->
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        @if ($isSelf)
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 whitespace-nowrap">
                                                {{ ucfirst($item->role?->role_name ?? 'N/A') }}
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.role.update', $item) }}" class="inline-flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="role-{{ $item->id }}" class="sr-only">Vai trò của {{ $item->name }}</label>
                                                <select id="role-{{ $item->id }}" name="role_id"
                                                    class="h-8 rounded-lg border-gray-300 text-xs py-0 pl-2.5 pr-7 focus:border-indigo-500 focus:ring-indigo-500">
                                                    @foreach ($roles as $role)
                                                        <option value="{{ $role->role_id }}" @selected($item->role_id == $role->role_id)>
                                                            {{ ucfirst($role->role_name) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit"
                                                    class="inline-flex items-center justify-center h-8 px-3 rounded-lg text-xs font-semibold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition whitespace-nowrap">
                                                    Lưu
                                                </button>
                                            </form>
                                        @endif
                                    </td>

                                    <!-- Trạng thái (1 dòng chuẩn, không vỡ chữ) -->
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 border',
                                            'bg-emerald-50 text-emerald-700 border-emerald-200' => $item->is_active,
                                            'bg-rose-50 text-rose-700 border-rose-200' => ! $item->is_active,
                                        ])>
                                            <span @class([
                                                'w-1.5 h-1.5 rounded-full shrink-0',
                                                'bg-emerald-500' => $item->is_active,
                                                'bg-rose-500' => ! $item->is_active,
                                            ]) aria-hidden="true"></span>
                                            {{ $item->is_active ? 'Hoạt động' : 'Đã khóa' }}
                                        </span>
                                    </td>

                                    <!-- Thao tác -->
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <button type="button" @click="showDetail = !showDetail"
                                                :aria-expanded="showDetail"
                                                class="inline-flex items-center justify-center h-8 px-3 rounded-lg text-xs font-semibold border transition whitespace-nowrap"
                                                :class="showDetail ? 'bg-slate-800 text-white border-slate-800' : 'bg-white hover:bg-gray-50 text-gray-700 border-gray-300'">
                                                <span x-text="showDetail ? 'Đóng' : 'Chi tiết'">Chi tiết</span>
                                            </button>

                                            @if (! $isSelf)
                                                <form method="POST" action="{{ route('admin.users.reset-password', $item) }}"
                                                    onsubmit="return confirm('Đặt lại mật khẩu của {{ $item->email }} về 123456?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="inline-flex items-center justify-center h-8 px-3 rounded-lg text-xs font-semibold border bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200 transition whitespace-nowrap">
                                                        Đặt lại MK
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('admin.users.toggle-active', $item) }}"
                                                    onsubmit="return confirm('{{ $item->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }} {{ $item->email }}?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" @class([
                                                        'inline-flex items-center justify-center h-8 px-3.5 rounded-lg text-xs font-semibold border transition whitespace-nowrap',
                                                        'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200' => $item->is_active,
                                                        'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' => ! $item->is_active,
                                                    ])>
                                                        {{ $item->is_active ? 'Khóa' : 'Mở khóa' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Dòng mở rộng Chi tiết trải ngang toàn bảng -->
                                <tr x-show="showDetail" style="display: none;" class="bg-slate-50/90">
                                    <td colspan="4" class="px-5 py-4">
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                                            <div>
                                                <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Mã tài khoản</div>
                                                <div class="font-bold text-gray-900 mt-0.5">#{{ $item->id }}</div>
                                            </div>
                                            <div>
                                                <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Số CCCD</div>
                                                <div class="font-semibold text-gray-800 mt-0.5 font-mono">{{ $item->cccd ?: 'Chưa cập nhật' }}</div>
                                            </div>
                                            <div>
                                                <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Số điện thoại</div>
                                                <div class="font-semibold text-gray-800 mt-0.5">{{ $item->phone ?: 'Chưa cập nhật' }}</div>
                                            </div>
                                            <div>
                                                <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Ngày sinh</div>
                                                <div class="font-semibold text-gray-800 mt-0.5">{{ $item->dob ? $item->dob->format('d/m/Y') : 'Chưa cập nhật' }}</div>
                                            </div>

                                            @if ($item->doctor)
                                                <div>
                                                    <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Chuyên khoa</div>
                                                    <div class="font-semibold text-emerald-700 mt-0.5">{{ $item->doctor->specialty?->specialty_name ?? '—' }}</div>
                                                </div>
                                                <div>
                                                    <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Cơ sở khám</div>
                                                    <div class="font-semibold text-gray-800 mt-0.5">{{ $item->doctor->clinic?->clinic_name ?? '—' }}</div>
                                                </div>
                                                <div>
                                                    <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Học vị / Kinh nghiệm</div>
                                                    <div class="font-semibold text-gray-800 mt-0.5">{{ $item->doctor->degree ?? 'Bác sĩ' }} ({{ $item->doctor->experience_years ?? 0 }} năm)</div>
                                                </div>
                                            @endif

                                            <div>
                                                <div class="text-gray-400 font-semibold uppercase tracking-wide text-[10px]">Ngày tạo tài khoản</div>
                                                <div class="font-semibold text-gray-800 mt-0.5">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                                            </div>
                                        </div>
                                        <div class="mt-3 pt-2.5 border-t border-gray-200/80 text-[11px] text-gray-500 flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                            <span>Mật khẩu được mã hóa 1 chiều theo chuẩn SC02. Dùng nút <strong>Đặt lại MK</strong> để cấp nhanh về mật khẩu mặc định <code class="font-mono font-bold text-gray-700">123456</code>.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @empty
                            <tbody>
                                <tr>
                                    <td colspan="4" class="px-5 py-12 text-center text-gray-500">
                                        Không tìm thấy tài khoản nào phù hợp với bộ lọc hiện tại.
                                    </td>
                                </tr>
                            </tbody>
                        @endforelse
                    </table>
                </div>
            </div>

            <div>{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
