<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                        </path>
                    </svg>
                </span>
                Quản Lý Danh Mục Y Tế (UC_A02)
            </h2>
            <a href="{{ route('admin.dashboard') }}"
                class="px-4 py-2 bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 text-sm font-semibold rounded-xl transition">
                &larr; Trang Quản Trị
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ activeTab: @js($activeTab) }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl font-semibold text-sm shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm shadow-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Tabs -->
            <div class="flex flex-wrap border-b border-slate-200 gap-2">
                <button type="button" @click="activeTab = 'specialties'"
                    :class="activeTab === 'specialties' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-gray-500 bg-slate-100/70'"
                    class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-2xl transition">
                    Chuyên khoa ({{ $specialties->count() }})
                </button>
                <button type="button" @click="activeTab = 'clinics'"
                    :class="activeTab === 'clinics' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-gray-500 bg-slate-100/70'"
                    class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-2xl transition">
                    Phòng khám ({{ $clinics->count() }})
                </button>
                <button type="button" @click="activeTab = 'doctors'"
                    :class="activeTab === 'doctors' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-gray-500 bg-slate-100/70'"
                    class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-2xl transition">
                    Bác sĩ ({{ $doctors->count() }})
                </button>
                <button type="button" @click="activeTab = 'symptoms'"
                    :class="activeTab === 'symptoms' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-gray-500 bg-slate-100/70'"
                    class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-2xl transition">
                    Triệu chứng AI ({{ $symptoms->count() }})
                </button>
            </div>

            <!-- TAB 1: CHUYÊN KHOA -->
            <div x-show="activeTab === 'specialties'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 h-fit">
                    <h3 class="font-bold text-gray-900 mb-4">Thêm Chuyên Khoa Mới</h3>
                    <form method="POST" action="{{ route('admin.catalog.specialties.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Tên chuyên khoa *</label>
                            <input type="text" name="specialty_name" required
                                placeholder="VD: Tim mạch"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Mô tả</label>
                            <textarea name="description" rows="3"
                                placeholder="Mô tả phạm vi khám chữa bệnh..."
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                        </div>
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                            + Thêm Chuyên Khoa
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Chuyên khoa</th>
                                <th class="px-4 py-3 text-center">Bác sĩ</th>
                                <th class="px-4 py-3 text-center">Triệu chứng</th>
                                <th class="px-4 py-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($specialties as $specialty)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-gray-900">{{ $specialty->specialty_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $specialty->description }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">{{ $specialty->doctors_count }}</td>
                                    <td class="px-4 py-3 text-center">{{ $specialty->symptoms_count }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.catalog.specialties.destroy', $specialty) }}"
                                            onsubmit="return confirm('Xóa chuyên khoa {{ $specialty->specialty_name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 1B: PHÒNG KHÁM (UC_A02) -->
            <div x-show="activeTab === 'clinics'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 h-fit">
                    <h3 class="font-bold text-gray-900 mb-4">Thêm Phòng Khám / Cơ Sở</h3>
                    <form method="POST" action="{{ route('admin.catalog.clinics.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Tên phòng khám *</label>
                            <input type="text" name="clinic_name" required placeholder="VD: Cơ sở 2 - Cầu Giấy"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Địa chỉ *</label>
                            <input type="text" name="address" required placeholder="VD: 123 Cầu Giấy, Hà Nội"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Số điện thoại</label>
                            <input type="text" name="phone" placeholder="024-3999-8888"
                                class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Mô tả</label>
                            <textarea name="description" rows="2" placeholder="Thông tin cơ sở..."
                                class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                        </div>
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                            + Thêm Phòng Khám
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Phòng khám & Địa chỉ</th>
                                <th class="px-4 py-3 text-center">Bác sĩ / Ca trực</th>
                                <th class="px-4 py-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($clinics as $clinic)
                                <tr x-data="{ editing: false }">
                                    <td class="px-4 py-3">
                                        <div x-show="!editing">
                                            <div class="font-bold text-gray-900">{{ $clinic->clinic_name }}</div>
                                            <div class="text-xs text-gray-500">{{ $clinic->address }}</div>
                                            @if ($clinic->phone)
                                                <div class="text-xs text-gray-400">SĐT: {{ $clinic->phone }}</div>
                                            @endif
                                        </div>
                                        <form x-show="editing" style="display: none;" method="POST"
                                            action="{{ route('admin.catalog.clinics.update', $clinic) }}" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="clinic_name" value="{{ $clinic->clinic_name }}" required
                                                class="w-full rounded-lg border-gray-300 text-xs">
                                            <input type="text" name="address" value="{{ $clinic->address }}" required
                                                class="w-full rounded-lg border-gray-300 text-xs">
                                            <input type="text" name="phone" value="{{ $clinic->phone }}" placeholder="SĐT"
                                                class="w-full rounded-lg border-gray-300 text-xs">
                                            <div class="flex gap-2">
                                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white text-xs font-bold rounded-lg">Lưu</button>
                                                <button type="button" @click="editing = false" class="px-2.5 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded">Hủy</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs text-gray-600">
                                        {{ $clinic->doctors_count }} BS / {{ $clinic->schedules_count }} ca
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                        <button type="button" @click="editing = !editing"
                                            class="text-xs font-bold text-emerald-600 hover:underline">Sửa</button>
                                        <form method="POST" action="{{ route('admin.catalog.clinics.destroy', $clinic) }}"
                                            class="inline"
                                            onsubmit="return confirm('Xóa phòng khám {{ $clinic->clinic_name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: BÁC SĨ -->
            <div x-show="activeTab === 'doctors'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 h-fit">
                    <h3 class="font-bold text-gray-900 mb-4">Thêm Tài Khoản & Hồ Sơ Bác Sĩ</h3>
                    <form method="POST" action="{{ route('admin.catalog.doctors.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Họ tên Bác sĩ *</label>
                            <input type="text" name="name" required placeholder="BS. Nguyễn Văn F"
                                class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Email đăng nhập *</label>
                            <input type="email" name="email" required placeholder="bs.nguyenvanf@smartclinic.vn"
                                class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Mật khẩu khởi tạo *</label>
                            <input type="password" name="password" required value="password"
                                class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Chuyên khoa *</label>
                                <select name="specialty_id" required class="w-full rounded-lg border-gray-300 text-sm">
                                    @foreach ($specialties as $sp)
                                        <option value="{{ $sp->specialty_id }}">{{ $sp->specialty_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Cơ sở *</label>
                                <select name="clinic_id" required class="w-full rounded-lg border-gray-300 text-sm">
                                    @foreach ($clinics as $cl)
                                        <option value="{{ $cl->clinic_id }}">{{ $cl->clinic_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Học vị</label>
                                <input type="text" name="degree" placeholder="Thạc sĩ Bác sĩ"
                                    class="w-full rounded-lg border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Kinh nghiệm (năm)</label>
                                <input type="number" name="experience_years" min="0" value="5"
                                    class="w-full rounded-lg border-gray-300 text-sm">
                            </div>
                        </div>
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                            + Tạo Hồ Sơ Bác Sĩ
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Bác sĩ</th>
                                <th class="px-4 py-3 text-left">Chuyên khoa</th>
                                <th class="px-4 py-3 text-left">Cơ sở</th>
                                <th class="px-4 py-3 text-center">Kinh nghiệm</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($doctors as $doc)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-gray-900">{{ $doc->degree }} {{ $doc->user?->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $doc->user?->email }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-emerald-700">{{ $doc->specialty?->specialty_name }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $doc->clinic?->clinic_name }}</td>
                                    <td class="px-4 py-3 text-center">{{ $doc->experience_years }} năm</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: TRIỆU CHỨNG -->
            <div x-show="activeTab === 'symptoms'" x-data="{ symptomQuery: '' }" style="display: none;" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 h-fit">
                    <h3 class="font-bold text-gray-900 mb-4">Thêm Triệu Chứng Chuẩn</h3>
                    <form method="POST" action="{{ route('admin.catalog.symptoms.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Mã triệu chứng *</label>
                            <input type="text" name="symptom_code" required placeholder="VD: SYM_CHEST_PAIN"
                                class="w-full rounded-lg border-gray-300 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Tên triệu chứng *</label>
                            <input type="text" name="symptom_name" required placeholder="VD: Đau tức ngực"
                                class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Chuyên khoa liên kết *</label>
                            <select name="specialty_id" required class="w-full rounded-lg border-gray-300 text-sm">
                                @foreach ($specialties as $sp)
                                    <option value="{{ $sp->specialty_id }}">{{ $sp->specialty_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                            + Thêm Triệu Chứng
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-3 bg-gray-50/70 border-b border-gray-200 flex items-center justify-between gap-3">
                        <input type="text" x-model.trim="symptomQuery" placeholder="Lọc nhanh theo mã, tên triệu chứng hoặc chuyên khoa..."
                            class="w-full sm:max-w-sm rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                        <span class="text-xs text-gray-500 whitespace-nowrap">Tổng: {{ $symptoms->count() }}</span>
                    </div>
                    <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500 sticky top-0">
                                <tr>
                                    <th class="px-4 py-3 text-left">Mã</th>
                                    <th class="px-4 py-3 text-left">Tên triệu chứng</th>
                                    <th class="px-4 py-3 text-left">Chuyên khoa</th>
                                    <th class="px-4 py-3 text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($symptoms as $sym)
                                    @php
                                        $symSearch = mb_strtolower($sym->symptom_code . ' ' . $sym->symptom_name . ' ' . ($sym->specialty?->specialty_name ?? ''));
                                    @endphp
                                    <tr x-show="!symptomQuery || @js($symSearch).includes(symptomQuery.toLowerCase())">
                                        <td class="px-4 py-2.5 font-mono text-xs font-bold text-gray-600 whitespace-nowrap">{{ $sym->symptom_code }}</td>
                                        <td class="px-4 py-2.5 font-semibold text-gray-900">{{ $sym->symptom_name }}</td>
                                        <td class="px-4 py-2.5 text-emerald-700 font-semibold whitespace-nowrap">{{ $sym->specialty?->specialty_name }}</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                            <form method="POST" action="{{ route('admin.catalog.symptoms.destroy', $sym) }}"
                                                onsubmit="return confirm('Xóa triệu chứng {{ $sym->symptom_name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Xóa</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
