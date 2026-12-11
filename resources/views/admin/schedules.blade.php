<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center p-2 bg-emerald-100 text-emerald-700 rounded-xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                        </path>
                    </svg>
                </span>
                <span>Lịch Làm Việc & Nghỉ Đột Xuất <span class="text-sm font-semibold text-emerald-600">(UC_A03, UC_A04, LH16)</span></span>
            </h2>
            <a href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                &larr; Trang Quản Trị
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ showCreateForm: @js($errors->hasAny(['doctor_id', 'clinic_id', 'work_date', 'start_time', 'end_time', 'max_patients'])) }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

            @if (session('success'))
                <div role="status" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl font-semibold text-sm shadow-xs">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm shadow-xs">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Thanh lọc gọn + nút mở form tạo khung giờ -->
            <div class="bg-white p-4 rounded-xl shadow-xs border border-gray-200/80 space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
                    <form method="GET" action="{{ route('admin.schedules.index') }}"
                        class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                        <div class="sm:col-span-3">
                            <label for="sched-date" class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Ngày làm việc</label>
                            <input id="sched-date" type="date" name="date" value="{{ $selectedDate }}"
                                class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div class="sm:col-span-4">
                            <label for="sched-doctor" class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Bác sĩ</label>
                            <select id="sched-doctor" name="doctor_id"
                                class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Tất cả bác sĩ</option>
                                @foreach ($doctors as $doc)
                                    <option value="{{ $doc->doctor_id }}" @selected((int) $selectedDoctorId === (int) $doc->doctor_id)>
                                        {{ $doc->user?->name }} ({{ $doc->specialty?->specialty_name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label for="sched-status" class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Trạng thái ca</label>
                            <select id="sched-status" name="status"
                                class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="all" @selected($selectedStatus === 'all')>Tất cả</option>
                                <option value="available" @selected($selectedStatus === 'available')>Còn trống</option>
                                <option value="full" @selected($selectedStatus === 'full')>Đã kín</option>
                                <option value="cancelled" @selected($selectedStatus === 'cancelled')>Nghỉ đột xuất</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit"
                                class="w-full h-10 px-4 bg-gray-900 hover:bg-gray-800 text-white text-sm font-semibold rounded-lg transition whitespace-nowrap">
                                Lọc
                            </button>
                        </div>
                    </form>

                    <div class="shrink-0 lg:border-l lg:border-gray-200 lg:pl-3">
                        <button type="button" @click="showCreateForm = !showCreateForm" :aria-expanded="showCreateForm"
                            class="inline-flex items-center justify-center gap-1.5 h-10 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-xs transition whitespace-nowrap w-full sm:w-auto">
                            <svg class="w-4 h-4 shrink-0 transition-transform" :class="{ 'rotate-45': showCreateForm }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span x-text="showCreateForm ? 'Đóng biểu mẫu' : 'Công bố ca mới'">Công bố ca mới</span>
                        </button>
                    </div>
                </div>

                <!-- Chọn nhanh ngày -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-gray-400 font-semibold">Chọn nhanh:</span>
                        <a href="{{ route('admin.schedules.index', ['date' => now()->toDateString(), 'doctor_id' => $selectedDoctorId, 'status' => $selectedStatus]) }}"
                            @class([
                                'px-2.5 py-1 rounded-lg font-semibold transition whitespace-nowrap',
                                'bg-emerald-100 text-emerald-800' => $selectedDate === now()->toDateString(),
                                'bg-slate-100 hover:bg-slate-200 text-slate-700' => $selectedDate !== now()->toDateString(),
                            ])>Hôm nay</a>
                        <a href="{{ route('admin.schedules.index', ['date' => now()->addDay()->toDateString(), 'doctor_id' => $selectedDoctorId, 'status' => $selectedStatus]) }}"
                            @class([
                                'px-2.5 py-1 rounded-lg font-semibold transition whitespace-nowrap',
                                'bg-emerald-100 text-emerald-800' => $selectedDate === now()->addDay()->toDateString(),
                                'bg-slate-100 hover:bg-slate-200 text-slate-700' => $selectedDate !== now()->addDay()->toDateString(),
                            ])>Ngày mai</a>
                        <a href="{{ route('admin.schedules.index', ['date' => '', 'doctor_id' => $selectedDoctorId, 'status' => $selectedStatus]) }}"
                            @class([
                                'px-2.5 py-1 rounded-lg font-semibold transition whitespace-nowrap',
                                'bg-emerald-100 text-emerald-800' => $selectedDate === '',
                                'bg-slate-100 hover:bg-slate-200 text-slate-700' => $selectedDate !== '',
                            ])>Tất cả ngày</a>
                    </div>
                    <span class="text-gray-500">
                        Đang hiển thị <strong>{{ $schedules->count() }}</strong> khung giờ trong <strong>{{ $scheduleGroups->count() }}</strong> nhóm bác sĩ/ngày
                    </span>
                </div>
            </div>

            <!-- Form tạo khung giờ khám mới (đóng/mở gọn) -->
            <div x-show="showCreateForm" x-transition style="display: none;"
                class="bg-white p-5 rounded-xl shadow-xs border border-emerald-200">
                <h3 class="font-bold text-gray-900 mb-3 text-sm">Công Bố Khung Giờ Khám Mới (UC_A03)</h3>
                <form method="POST" action="{{ route('admin.schedules.store') }}"
                    class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="md:col-span-3">
                        <label for="new-doctor" class="block text-xs font-semibold text-gray-700 mb-1">Bác sĩ *</label>
                        <select id="new-doctor" name="doctor_id" required class="w-full h-10 rounded-lg border-gray-300 text-sm">
                            @foreach ($doctors as $doc)
                                <option value="{{ $doc->doctor_id }}">
                                    {{ $doc->user?->name }} ({{ $doc->specialty?->specialty_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="new-clinic" class="block text-xs font-semibold text-gray-700 mb-1">Cơ sở *</label>
                        <select id="new-clinic" name="clinic_id" required class="w-full h-10 rounded-lg border-gray-300 text-sm">
                            @foreach ($clinics as $cl)
                                <option value="{{ $cl->clinic_id }}">{{ $cl->clinic_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="new-date" class="block text-xs font-semibold text-gray-700 mb-1">Ngày khám *</label>
                        <input id="new-date" type="date" name="work_date" required value="{{ old('work_date', now()->addDay()->toDateString()) }}"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="md:col-span-2">
                        <label for="new-start" class="block text-xs font-semibold text-gray-700 mb-1">Bắt đầu *</label>
                        <input id="new-start" type="time" name="start_time" required value="{{ old('start_time', '08:00') }}"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="md:col-span-2">
                        <label for="new-end" class="block text-xs font-semibold text-gray-700 mb-1">Kết thúc *</label>
                        <input id="new-end" type="time" name="end_time" required value="{{ old('end_time', '08:30') }}"
                            class="w-full h-10 rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="md:col-span-1">
                        <button type="submit"
                            class="w-full h-10 px-3 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-lg shadow-xs transition">
                            + Tạo
                        </button>
                    </div>
                </form>
            </div>

            <!-- Danh sách khung giờ gom nhóm theo Bác sĩ & Ngày dạng lưới nhỏ gọn -->
            @if ($scheduleGroups->isEmpty())
                <div class="bg-white rounded-xl shadow-xs border border-gray-200/80 p-10 text-center text-gray-500 text-sm">
                    Không có khung giờ khám nào khớp với bộ lọc hiện tại.
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($scheduleGroups as $index => $group)
                        <div x-data="{ open: @js($index < 5) }"
                            class="bg-white rounded-xl shadow-xs border border-gray-200/80 overflow-hidden">
                            <!-- Header nhóm Bác sĩ + Ngày -->
                            <button type="button" @click="open = !open" :aria-expanded="open"
                                class="w-full px-5 py-3.5 bg-gray-50/80 hover:bg-gray-100/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-left transition">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200 font-mono text-xs font-bold whitespace-nowrap">
                                        {{ $group['work_date_label'] }}
                                    </span>
                                    <span class="font-bold text-gray-900 text-sm">
                                        {{ $group['doctor_degree'] }} {{ $group['doctor_name'] }}
                                    </span>
                                    <span class="text-xs font-semibold text-emerald-700">
                                        {{ $group['specialty_name'] }}
                                    </span>
                                    <span class="text-xs text-gray-400 hidden md:inline">&bull; {{ $group['clinic_name'] }}</span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold whitespace-nowrap">
                                        {{ $group['available_count'] }} trống
                                    </span>
                                    @if ($group['full_count'] > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-semibold whitespace-nowrap">
                                            {{ $group['full_count'] }} đã kín
                                        </span>
                                    @endif
                                    @if ($group['day_off_count'] > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-semibold whitespace-nowrap">
                                            {{ $group['day_off_count'] }} nghỉ
                                        </span>
                                    @endif
                                    <svg class="w-4 h-4 text-gray-400 transition-transform shrink-0" :class="{ 'rotate-180': open }"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </button>

                            <!-- Lưới các khung giờ 6 cột siêu gọn -->
                            <div x-show="open" class="p-4 border-t border-gray-100">
                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5">
                                    @foreach ($group['slots'] as $schedule)
                                        @php
                                            $isOff = $schedule->is_day_off || $schedule->status === \App\Models\Schedule::STATUS_CANCELLED;
                                            $isFull = ! $isOff && $schedule->status === \App\Models\Schedule::STATUS_FULL;
                                        @endphp
                                        <div @class([
                                            'p-2.5 rounded-xl border flex flex-col justify-between gap-2 text-xs transition',
                                            'bg-rose-50/70 border-rose-200' => $isOff,
                                            'bg-amber-50/70 border-amber-200' => $isFull,
                                            'bg-emerald-50/40 border-emerald-200/80' => ! $isOff && ! $isFull,
                                        ])>
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-mono font-bold text-gray-900 whitespace-nowrap">
                                                    {{ substr((string) $schedule->start_time, 0, 5) }}–{{ substr((string) $schedule->end_time, 0, 5) }}
                                                </span>
                                                <span @class([
                                                    'font-mono text-[11px] font-bold px-1.5 py-0.5 rounded whitespace-nowrap',
                                                    'bg-rose-100 text-rose-700' => $isOff,
                                                    'bg-amber-100 text-amber-800' => $isFull,
                                                    'bg-emerald-100 text-emerald-700' => ! $isOff && ! $isFull,
                                                ])>
                                                    {{ $schedule->active_appointments_count }}/{{ $schedule->max_patients }}
                                                </span>
                                            </div>

                                            @if (! $isOff)
                                                <form method="POST" action="{{ route('admin.schedules.day-off', $schedule) }}"
                                                    onsubmit="return confirm('Xác nhận đóng ca {{ substr((string) $schedule->start_time, 0, 5) }}–{{ substr((string) $schedule->end_time, 0, 5) }} ngày {{ $group['work_date_label'] }} nghỉ đột xuất (LH16)?');">
                                                    @csrf
                                                    <button type="submit"
                                                        class="w-full py-1 px-2 bg-white hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 text-[11px] font-bold rounded-lg transition whitespace-nowrap">
                                                        Nghỉ đột xuất
                                                    </button>
                                                </form>
                                            @else
                                                <div class="text-center py-1 text-[11px] font-bold text-rose-700 bg-rose-100/70 rounded-lg whitespace-nowrap">
                                                    Đã nghỉ (LH16)
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
