<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-bold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                        </path>
                    </svg>
                </span>
                Không Gian Quản Trị Hệ Thống (Admin Portal)
            </h2>
            <span class="inline-flex items-center px-3 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 text-sm font-semibold rounded-full whitespace-nowrap self-start sm:self-center">
                Vai trò: Quản trị viên
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Thẻ chào mừng & Nút điều hướng nhanh -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-100 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Xin chào, {{ Auth::user()->name }}</h3>
                    <p class="text-sm text-gray-600 mt-1">Bảng điều khiển trung tâm Smart Clinic — quản lý danh mục y tế, công bố lịch khám, xử lý nghỉ đột xuất và báo cáo thống kê.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.index') }}"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                        Tài khoản & Phân quyền
                    </a>
                    <a href="{{ route('admin.catalog.index') }}"
                        class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                        Quản lý Danh mục
                    </a>
                    <a href="{{ route('admin.schedules.index') }}"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                        Lịch trực & Nghỉ đột xuất
                    </a>
                    <a href="{{ route('admin.audit-logs.index') }}"
                        class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-sm font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                        Nhật ký hệ thống
                    </a>
                </div>
            </div>

            <!-- Thanh Bộ lọc Thời gian & Xuất Báo cáo CSV (UC_A05) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Kỳ thống kê:</span>
                        @foreach ($periodLabels as $key => $label)
                            <a href="{{ route('admin.dashboard', ['period' => $key]) }}"
                                @class([
                                    'px-3.5 py-1.5 rounded-full text-xs font-bold border transition whitespace-nowrap',
                                    'bg-emerald-600 text-white border-emerald-600 shadow-xs' => $period === $key,
                                    'bg-gray-50 text-gray-700 border-gray-200 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200' => $period !== $key,
                                ])>
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500">
                        Phạm vi dữ liệu: <strong class="text-gray-700">{{ $periodRangeLabel }}</strong>
                    </p>
                </div>

                <a href="{{ route('admin.dashboard.export-csv', ['period' => $period]) }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                    Xuất báo cáo CSV ({{ $periodLabels[$period] ?? 'Toàn thời gian' }})
                </a>
            </div>

            <!-- Khối chức năng quản trị -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="{{ route('admin.catalog.index', ['tab' => 'specialties']) }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-blue-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                            </path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 group-hover:text-blue-600 transition">Danh Mục Y Tế (UC_A02)</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700 whitespace-nowrap">Mở &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">
                        {{ $stats['specialties_count'] }} Chuyên khoa &bull; {{ $stats['doctors_count'] }} Bác sĩ &bull; {{ $stats['symptoms_count'] }} Triệu chứng AI.
                    </p>
                </a>

                <a href="{{ route('admin.schedules.index') }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-emerald-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                            </path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 group-hover:text-emerald-600 transition">Lịch Trực & Nghỉ Đột Xuất</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 whitespace-nowrap">Quản lý &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">
                        Công bố khung giờ khám (`UC_A03`) và đóng ca nghỉ đột xuất gắn cờ `LH16` ({{ $stats['day_off_schedules_count'] }} ca đã đóng).
                    </p>
                </a>

                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                            </path>
                        </svg>
                    </div>
                    <h4 class="font-bold text-lg text-gray-900">Tỷ Lệ Vận Hành (UC_A05)</h4>
                    <p class="text-sm text-gray-600 mt-2">
                        Tỷ lệ đến khám: <strong class="text-emerald-700">{{ $stats['attendance_rate'] }}%</strong>
                        &bull;
                        Tỷ lệ hủy/vắng: <strong class="text-rose-700">{{ $stats['cancellation_rate'] }}%</strong>
                    </p>
                </div>
            </div>

            <!-- Thống kê chi tiết lịch hẹn theo trạng thái (UC_A05) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h4 class="font-bold text-lg text-gray-900">Thống Kê Lịch Hẹn Toàn Hệ Thống (UC_A05)</h4>
                    <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-100 px-3 py-1 rounded-full whitespace-nowrap self-start sm:self-center">
                        {{ $periodLabels[$period] ?? 'Toàn thời gian' }}
                    </span>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                        <p class="text-xs font-bold uppercase text-gray-500">Tổng lịch hẹn</p>
                        <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['total_appointments'] }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                        <p class="text-xs font-bold uppercase text-amber-700">Chờ khám (Pending)</p>
                        <p class="text-2xl font-extrabold text-amber-800 mt-1">{{ $stats['pending'] }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200">
                        <p class="text-xs font-bold uppercase text-indigo-700">Đã Check-in</p>
                        <p class="text-2xl font-extrabold text-indigo-800 mt-1">{{ $stats['checked_in'] }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-blue-50 border border-blue-200">
                        <p class="text-xs font-bold uppercase text-blue-700">Đang khám</p>
                        <p class="text-2xl font-extrabold text-blue-800 mt-1">{{ $stats['in_progress'] }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                        <p class="text-xs font-bold uppercase text-emerald-700">Hoàn thành</p>
                        <p class="text-2xl font-extrabold text-emerald-800 mt-1">{{ $stats['completed'] }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200">
                        <p class="text-xs font-bold uppercase text-rose-700">Hủy / Vắng ({{ $stats['no_show'] }} No-show)</p>
                        <p class="text-2xl font-extrabold text-rose-800 mt-1">{{ $stats['cancelled'] }}</p>
                    </div>
                </div>
            </div>

            <!-- Khối 2 Biểu đồ Trực quan: Donut Trạng thái & Cột Chuyên khoa (UC_A05) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Biểu đồ 1: Tỷ trọng trạng thái lịch hẹn -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between"
                    x-data="{ activeSegment: null }">
                    <div>
                        <h4 class="font-bold text-base text-gray-900">Biểu Đồ Tỷ Trọng Trạng Thái Lịch Hẹn</h4>
                        <p class="text-xs text-gray-500 mt-0.5">Di chuột hoặc chạm vào từng mục để xem chi tiết số lượng & tỷ lệ</p>
                    </div>

                    <div class="mt-6 flex flex-col sm:flex-row items-center gap-6">
                        <div class="relative w-44 h-44 shrink-0">
                            <svg viewBox="0 0 42 42" class="w-full h-full" role="img"
                                aria-label="Biểu đồ tròn phân bổ trạng thái lịch hẹn">
                                <circle cx="21" cy="21" r="15.91549431" fill="transparent" stroke="#f3f4f6" stroke-width="5.5"></circle>
                                @foreach ($statusChartSegments as $seg)
                                    @if ($seg['count'] > 0)
                                        <circle cx="21" cy="21" r="15.91549431" fill="transparent"
                                            stroke="{{ $seg['stroke'] }}"
                                            stroke-width="5.5"
                                            stroke-dasharray="{{ $seg['dash_array'] }}"
                                            stroke-dashoffset="{{ $seg['dash_offset'] }}"
                                            class="transition-opacity duration-200 cursor-pointer"
                                            :class="activeSegment && activeSegment.key !== '{{ $seg['key'] }}' ? 'opacity-35' : 'opacity-100'"
                                            @mouseenter="activeSegment = @js($seg)"
                                            @mouseleave="activeSegment = null">
                                            <title>{{ $seg['label'] }}: {{ $seg['count'] }} lượt ({{ $seg['percent'] }}%)</title>
                                        </circle>
                                    @endif
                                @endforeach
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none px-3">
                                <template x-if="!activeSegment">
                                    <div>
                                        <span class="block text-2xl font-extrabold text-gray-900">{{ $stats['total_appointments'] }}</span>
                                        <span class="block text-[11px] font-semibold uppercase text-gray-500">Tổng lượt</span>
                                    </div>
                                </template>
                                <template x-if="activeSegment">
                                    <div>
                                        <span class="block text-xl font-extrabold text-gray-900" x-text="activeSegment.percent + '%'"></span>
                                        <span class="block text-[11px] font-bold text-gray-600 leading-tight" x-text="activeSegment.label + ' (' + activeSegment.count + ')'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex-1 w-full space-y-2">
                            @foreach ($statusChartSegments as $seg)
                                <div class="flex items-center justify-between text-xs p-2 rounded-lg border border-transparent hover:bg-gray-50 hover:border-gray-200 transition cursor-pointer"
                                    @mouseenter="activeSegment = @js($seg)"
                                    @mouseleave="activeSegment = null">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full shrink-0 {{ $seg['dot'] }}"></span>
                                        <span class="font-semibold text-gray-700">{{ $seg['label'] }}</span>
                                    </div>
                                    <div class="font-mono font-bold text-gray-900 whitespace-nowrap">
                                        {{ $seg['count'] }} <span class="text-gray-400 font-normal">({{ $seg['percent'] }}%)</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Biểu đồ 2: Phân bổ lượt đặt theo chuyên khoa -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-base text-gray-900">Biểu Đồ Lượt Khám Theo Chuyên Khoa</h4>
                        <p class="text-xs text-gray-500 mt-0.5">So sánh nhu cầu đặt lịch thực tế giữa các chuyên khoa</p>
                    </div>

                    <div class="mt-5 space-y-3.5" role="img" aria-label="Biểu đồ thanh ngang phân bổ lượt khám theo chuyên khoa">
                        @foreach ($specialtyStats as $item)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs gap-2">
                                    <span class="font-bold text-gray-800 truncate">{{ $item['specialty_name'] }}</span>
                                    <span class="font-mono font-bold text-indigo-700 whitespace-nowrap">
                                        {{ $item['appointments_count'] }} lượt
                                        <span class="text-gray-400 font-normal">({{ $item['share_percent'] }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full h-3 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-indigo-600 to-teal-500 rounded-full transition-all duration-500"
                                        style="width: {{ $item['bar_percent'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Bảng chi tiết theo chuyên khoa -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h4 class="font-bold text-lg text-gray-900">Phân Bổ Theo Chuyên Khoa</h4>
                    @if ($stats['affected_by_leave'] > 0)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 whitespace-nowrap self-start sm:self-center">
                            ⚠ {{ $stats['affected_by_leave'] }} lịch Pending bị ảnh hưởng nghỉ đột xuất (LH16)
                        </span>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3 text-left">Chuyên khoa</th>
                                <th class="px-6 py-3 text-center">Số bác sĩ</th>
                                <th class="px-6 py-3 text-center">Số triệu chứng AI</th>
                                <th class="px-6 py-3 text-center">Lượt đặt lịch</th>
                                <th class="px-6 py-3 text-center">Tỷ trọng</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($specialtyStats as $item)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-3 font-semibold text-gray-900">{{ $item['specialty_name'] }}</td>
                                    <td class="px-6 py-3 text-center text-gray-700">{{ $item['doctors_count'] }}</td>
                                    <td class="px-6 py-3 text-center text-gray-700">{{ $item['symptoms_count'] }}</td>
                                    <td class="px-6 py-3 text-center font-bold text-indigo-700">{{ $item['appointments_count'] }}</td>
                                    <td class="px-6 py-3 text-center font-mono text-xs text-gray-600">{{ $item['share_percent'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
