<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 leading-tight">
                    Bàn Tiếp Đón Lễ Tân
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tổng quan tiếp nhận ngày {{ $todayLabel }} &bull; Nhân viên trực: <strong class="text-slate-700">{{ Auth::user()->name }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('receptionist.checkin.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                    Mở Quầy Tiếp Đón &rarr;
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Chỉ số vận hành hôm nay -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <a href="{{ route('receptionist.checkin.index') }}"
                    class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 hover:border-slate-300 transition">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tổng lịch hôm nay</p>
                    <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $summary['total'] ?? 0 }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">Ngày {{ $todayLabel }}</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['status' => 'pending']) }}"
                    class="bg-white p-4 rounded-2xl shadow-xs border border-amber-200/80 hover:border-amber-400 transition">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Chờ Check-in</p>
                    <p class="text-3xl font-extrabold text-amber-800 mt-1.5">{{ $summary['pending'] ?? 0 }}</p>
                    <p class="text-[11px] text-amber-600/80 mt-1">Cần check-in tại quầy</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['status' => 'checked_in']) }}"
                    class="bg-white p-4 rounded-2xl shadow-xs border border-indigo-200/80 hover:border-indigo-400 transition">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Đã tiếp nhận</p>
                    <p class="text-3xl font-extrabold text-indigo-800 mt-1.5">{{ $summary['checked_in'] ?? 0 }}</p>
                    <p class="text-[11px] text-indigo-600/80 mt-1">Đã cấp số thứ tự</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['status' => 'pending']) }}"
                    class="bg-white p-4 rounded-2xl shadow-xs border border-rose-200/80 hover:border-rose-400 transition">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Quá giờ (&ge; 15 phút)</p>
                    <p class="text-3xl font-extrabold text-rose-800 mt-1.5">{{ $noShowEligibleCount ?? 0 }}</p>
                    <p class="text-[11px] text-rose-600/80 mt-1">Đủ điều kiện vắng mặt</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['tab' => 'affected']) }}"
                    class="bg-white p-4 rounded-2xl shadow-xs border border-orange-200/80 hover:border-orange-400 transition">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-orange-700">Nghỉ đột xuất chưa gọi</p>
                    <p class="text-3xl font-extrabold text-orange-800 mt-1.5">{{ $uncontactedLeaveCount ?? 0 }}</p>
                    <p class="text-[11px] text-orange-600/80 mt-1">Cần gọi hỗ trợ đổi lịch</p>
                </a>
            </div>

            <!-- Nội dung vận hành trực tiếp -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Danh sách bệnh nhân sắp đến khám -->
                <div class="lg:col-span-2 bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-base text-slate-900">Lịch hẹn sắp đến cần tiếp đón</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Danh sách lượt khám gần nhất từ hôm nay trở đi</p>
                        </div>
                        <a href="{{ route('receptionist.checkin.index', ['date' => '']) }}"
                            class="text-xs font-bold text-emerald-700 hover:text-emerald-800 whitespace-nowrap">
                            Xem toàn bộ &rarr;
                        </a>
                    </div>

                    @if ($upcomingAppointments->isEmpty())
                        <div class="p-10 text-center text-sm text-slate-500">
                            Hiện chưa có lịch hẹn nào đang chờ tiếp nhận.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-sm">
                                <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Thời gian</th>
                                        <th class="px-4 py-3 text-left">Bệnh nhân</th>
                                        <th class="px-4 py-3 text-left">Bác sĩ &amp; Khoa</th>
                                        <th class="px-4 py-3 text-center">Trạng thái</th>
                                        <th class="px-4 py-3 text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($upcomingAppointments as $appt)
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="font-mono font-bold text-slate-900">{{ substr((string) $appt->start_time, 0, 5) }}</div>
                                                <div class="text-xs text-slate-500">{{ $appt->appointment_date?->format('d/m/Y') }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-slate-900">{{ $appt->patient?->name }}</div>
                                                <div class="text-xs font-mono text-slate-500">{{ $appt->appointment_code }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-slate-800">{{ $appt->doctor?->user?->name }}</div>
                                                <div class="text-xs text-emerald-700">{{ $appt->doctor?->specialty?->specialty_name }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                                @if ($appt->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                                                        STT #{{ $appt->queue_number }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                                        Chờ tiếp nhận
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                @if ($appt->status === \App\Models\Appointment::STATUS_PENDING && ! $appt->is_affected_by_leave)
                                                    <form method="POST" action="{{ route('receptionist.appointments.check-in', $appt) }}">
                                                        @csrf
                                                        <button type="submit"
                                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                                                            Tiếp nhận
                                                        </button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('receptionist.checkin.index', ['date' => $appt->appointment_date?->format('Y-m-d'), 'search' => $appt->appointment_code]) }}"
                                                        class="text-xs font-semibold text-slate-600 hover:text-emerald-700">
                                                        Chi tiết &rarr;
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- Danh sách ca nghỉ đột xuất cần gọi -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden flex flex-col">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-base text-slate-900">Cần liên hệ hỗ trợ</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Lịch bị ảnh hưởng do bác sĩ nghỉ đột xuất</p>
                        </div>
                        <a href="{{ route('receptionist.checkin.index', ['tab' => 'affected']) }}"
                            class="text-xs font-bold text-amber-700 hover:text-amber-800 whitespace-nowrap">
                            Xử lý &rarr;
                        </a>
                    </div>

                    <div class="p-4 flex-1 space-y-3">
                        @forelse ($urgentLeaveAppointments as $leaveAppt)
                            <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200/80 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-sm text-slate-900 truncate">{{ $leaveAppt->patient?->name }}</span>
                                    <span class="font-mono text-xs font-bold text-rose-700 whitespace-nowrap">{{ $leaveAppt->appointment_code }}</span>
                                </div>
                                <div class="text-xs text-slate-600">
                                    {{ $leaveAppt->doctor?->user?->name }} &bull; {{ substr((string) $leaveAppt->start_time, 0, 5) }} ngày {{ $leaveAppt->appointment_date?->format('d/m/Y') }}
                                </div>
                                <div class="text-xs font-mono font-bold text-indigo-700 pt-0.5">
                                    SĐT: {{ $leaveAppt->patient?->phone ?? 'Chưa có SĐT' }}
                                </div>
                            </div>
                        @empty
                            <div class="h-full flex flex-col items-center justify-center text-center py-8 px-4 text-slate-500 text-xs">
                                <p class="font-semibold text-slate-700">Không có lịch tồn đọng cần gọi</p>
                                <p class="mt-1">Tất cả các trường hợp bác sĩ nghỉ đột xuất đều đã được xử lý.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
