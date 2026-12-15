<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-xl sm:text-2xl text-slate-900 leading-tight flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-9 h-9 bg-emerald-50 text-emerald-700 border border-emerald-200/70 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                        </path>
                    </svg>
                </span>
                Không Gian Quản Trị Hệ Thống
            </h2>
            <a href="{{ route('admin.dashboard.export-csv', ['period' => $period]) }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                    </path>
                </svg>
                Xuất báo cáo CSV ({{ $periodLabels[$period] ?? 'Toàn thời gian' }})
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Bộ lọc kỳ thống kê --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-1">Kỳ thống kê:</span>
                    @foreach ($periodLabels as $key => $label)
                        <a href="{{ route('admin.dashboard', ['period' => $key]) }}"
                            @class([
                                'px-3.5 py-1.5 rounded-full text-xs font-semibold border transition whitespace-nowrap',
                                'bg-emerald-600 text-white border-emerald-600 shadow-xs' => $period === $key,
                                'bg-slate-50 text-slate-700 border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200' => $period !== $key,
                            ])>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">
                    Phạm vi: <strong class="text-slate-700">{{ $periodRangeLabel }}</strong>
                </p>
            </div>

            {{-- 4 chỉ số vận hành chính --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tổng lịch hẹn</p>
                    <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $stats['total_appointments'] }}</p>
                    <p class="text-xs text-slate-500 mt-1">
                        Hoàn thành: <span class="font-semibold text-emerald-700">{{ $stats['completed'] }}</span>
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Tỷ lệ đến khám</p>
                    <p class="text-3xl font-extrabold text-emerald-700 mt-1.5">{{ $stats['attendance_rate'] }}%</p>
                    <p class="text-xs text-slate-500 mt-1">
                        Hủy / vắng: <span class="font-semibold text-rose-600">{{ $stats['cancellation_rate'] }}%</span>
                    </p>
                </div>

                <a href="{{ route('admin.catalog.index') }}"
                    class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-theme-xs hover:border-emerald-300 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quy mô chuyên môn</p>
                    <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $stats['doctors_count'] }} <span class="text-sm font-semibold text-slate-500">bác sĩ</span></p>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $stats['specialties_count'] }} chuyên khoa &bull; {{ $stats['symptoms_count'] }} triệu chứng
                    </p>
                </a>

                <a href="{{ route('admin.schedules.index') }}"
                    class="bg-white p-5 rounded-2xl border {{ $stats['affected_by_leave'] > 0 ? 'border-rose-200 hover:border-rose-400' : 'border-slate-200/80 hover:border-emerald-300' }} shadow-theme-xs transition">
                    <p class="text-xs font-semibold uppercase tracking-wider {{ $stats['affected_by_leave'] > 0 ? 'text-rose-700' : 'text-slate-500' }}">
                        Lịch ảnh hưởng nghỉ đột xuất
                    </p>
                    <p class="text-3xl font-extrabold {{ $stats['affected_by_leave'] > 0 ? 'text-rose-700' : 'text-slate-900' }} mt-1.5">
                        {{ $stats['affected_by_leave'] }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $stats['day_off_schedules_count'] }} ca đã đóng lịch
                    </p>
                </a>
            </div>

            {{-- Chi tiết lịch hẹn theo trạng thái --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h4 class="font-bold text-base text-slate-900">Thống Kê Lịch Hẹn Toàn Hệ Thống</h4>
                    <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-3 py-1 rounded-full whitespace-nowrap self-start sm:self-center">
                        {{ $periodLabels[$period] ?? 'Toàn thời gian' }}
                    </span>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                        <p class="text-[11px] font-bold uppercase text-slate-500">Tổng lượt</p>
                        <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total_appointments'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200/80">
                        <p class="text-[11px] font-bold uppercase text-amber-700">Chờ tiếp đón</p>
                        <p class="text-2xl font-extrabold text-amber-800 mt-1">{{ $stats['pending'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200/80">
                        <p class="text-[11px] font-bold uppercase text-indigo-700">Đã tiếp nhận</p>
                        <p class="text-2xl font-extrabold text-indigo-800 mt-1">{{ $stats['checked_in'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-sky-50/70 border border-sky-200/80">
                        <p class="text-[11px] font-bold uppercase text-sky-700">Đang khám</p>
                        <p class="text-2xl font-extrabold text-sky-800 mt-1">{{ $stats['in_progress'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80">
                        <p class="text-[11px] font-bold uppercase text-emerald-700">Hoàn thành</p>
                        <p class="text-2xl font-extrabold text-emerald-800 mt-1">{{ $stats['completed'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200/80">
                        <p class="text-[11px] font-bold uppercase text-rose-700">Hủy / Vắng ({{ $stats['no_show'] }})</p>
                        <p class="text-2xl font-extrabold text-rose-800 mt-1">{{ $stats['cancelled'] }}</p>
                    </div>
                </div>
            </div>

            {{-- 2 Biểu đồ trực quan --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Biểu đồ 1: Tỷ trọng trạng thái --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs p-5 flex flex-col justify-between"
                    x-data="{ activeSegment: null }">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Biểu Đồ Tỷ Trọng Trạng Thái Lịch Hẹn</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Di chuột vào từng phần để xem số lượng và tỷ lệ</p>
                    </div>

                    <div class="mt-5 flex flex-col sm:flex-row items-center gap-6">
                        <div class="relative w-44 h-44 shrink-0">
                            <svg viewBox="0 0 42 42" class="w-full h-full" role="img"
                                aria-label="Biểu đồ tròn phân bổ trạng thái lịch hẹn">
                                <circle cx="21" cy="21" r="15.91549431" fill="transparent" stroke="#f1f5f9" stroke-width="5.5"></circle>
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
                                        <span class="block text-2xl font-extrabold text-slate-900">{{ $stats['total_appointments'] }}</span>
                                        <span class="block text-[11px] font-semibold uppercase text-slate-500">Tổng lượt</span>
                                    </div>
                                </template>
                                <template x-if="activeSegment">
                                    <div>
                                        <span class="block text-xl font-extrabold text-slate-900" x-text="activeSegment.percent + '%'"></span>
                                        <span class="block text-[11px] font-bold text-slate-600 leading-tight" x-text="activeSegment.label + ' (' + activeSegment.count + ')'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex-1 w-full space-y-1.5">
                            @foreach ($statusChartSegments as $seg)
                                <div class="flex items-center justify-between text-xs p-2 rounded-lg border border-transparent hover:bg-slate-50 hover:border-slate-200 transition cursor-pointer"
                                    @mouseenter="activeSegment = @js($seg)"
                                    @mouseleave="activeSegment = null">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $seg['dot'] }}"></span>
                                        <span class="font-semibold text-slate-700">{{ $seg['label'] }}</span>
                                    </div>
                                    <div class="font-mono font-bold text-slate-900 whitespace-nowrap">
                                        {{ $seg['count'] }} <span class="text-slate-400 font-normal">({{ $seg['percent'] }}%)</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Biểu đồ 2: Lượt khám theo chuyên khoa --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs p-5 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Biểu Đồ Lượt Khám Theo Chuyên Khoa</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Phân bổ nhu cầu đặt lịch giữa các chuyên khoa</p>
                    </div>

                    <div class="mt-5 space-y-3.5" role="img" aria-label="Biểu đồ thanh ngang phân bổ lượt khám theo chuyên khoa">
                        @foreach ($specialtyStats as $item)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs gap-2">
                                    <span class="font-semibold text-slate-800 truncate">{{ $item['specialty_name'] }}</span>
                                    <span class="font-mono font-bold text-emerald-700 whitespace-nowrap">
                                        {{ $item['appointments_count'] }} lượt
                                        <span class="text-slate-400 font-normal">({{ $item['share_percent'] }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-emerald-600 to-teal-500 rounded-full transition-all duration-500"
                                        style="width: {{ $item['bar_percent'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Bảng chuyên khoa & Nhật ký hoạt động gần đây --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <h4 class="font-bold text-base text-slate-900">Phân Bổ Theo Chuyên Khoa</h4>
                        @if ($stats['affected_by_leave'] > 0)
                            <a href="{{ route('admin.schedules.index') }}"
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap hover:bg-rose-100 transition">
                                {{ $stats['affected_by_leave'] }} lịch chờ bị ảnh hưởng nghỉ đột xuất
                            </a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left">Chuyên khoa</th>
                                    <th class="px-4 py-3 text-center">Bác sĩ</th>
                                    <th class="px-4 py-3 text-center">Triệu chứng</th>
                                    <th class="px-4 py-3 text-center">Lượt đặt</th>
                                    <th class="px-4 py-3 text-center">Tỷ trọng</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($specialtyStats as $item)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="px-5 py-3 font-semibold text-slate-900">{{ $item['specialty_name'] }}</td>
                                        <td class="px-4 py-3 text-center text-slate-700">{{ $item['doctors_count'] }}</td>
                                        <td class="px-4 py-3 text-center text-slate-700">{{ $item['symptoms_count'] }}</td>
                                        <td class="px-4 py-3 text-center font-bold text-emerald-700">{{ $item['appointments_count'] }}</td>
                                        <td class="px-4 py-3 text-center font-mono text-xs text-slate-600">{{ $item['share_percent'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs overflow-hidden flex flex-col">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <h4 class="font-bold text-base text-slate-900">Hoạt động gần đây</h4>
                        <a href="{{ route('admin.audit-logs.index') }}"
                            class="text-xs font-semibold text-emerald-700 hover:underline whitespace-nowrap">
                            Xem nhật ký &rarr;
                        </a>
                    </div>
                    <div class="divide-y divide-slate-100 flex-1">
                        @forelse ($recentLogs as $log)
                            <div class="px-5 py-3.5 hover:bg-slate-50/60 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-800">{{ $log->action_label }}</span>
                                    <span class="text-[11px] font-mono text-slate-400 whitespace-nowrap">
                                        {{ $log->created_at?->format('H:i d/m') }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $log->actor?->name ?? 'Hệ thống' }}
                                    @if ($log->note)
                                        <span class="text-slate-300">&bull;</span> {{ \Illuminate\Support\Str::limit($log->note, 60) }}
                                    @endif
                                </p>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-slate-500">
                                Chưa có hoạt động nào được ghi nhận.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
