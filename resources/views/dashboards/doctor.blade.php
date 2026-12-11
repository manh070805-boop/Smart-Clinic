<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </span>
                Không Gian Bác Sĩ (Doctor Portal)
            </h2>
            <span class="px-3 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 text-sm font-semibold rounded-full">
                Vai trò: Bác sĩ điều trị
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Thông tin Bác sĩ -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-100 p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Bác sĩ: {{ Auth::user()->name }}</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Chuyên khoa: <span
                                class="font-semibold text-blue-600">{{ Auth::user()->doctor?->specialty?->specialty_name ?? 'Chưa phân khoa' }}</span>
                            |
                            Cơ sở: <span
                                class="font-semibold text-gray-800">{{ Auth::user()->doctor?->clinic?->clinic_name ?? 'Smart Clinic Vinh' }}</span>
                        </p>
                    </div>
                    <a href="{{ route('doctor.queue.index') }}"
                        class="inline-flex items-center justify-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                        Mở Hàng Đợi Khám Bệnh &rarr;
                    </a>
                </div>
            </div>

            <!-- Số liệu khám hôm nay -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="{{ route('doctor.queue.index') }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-gray-100 hover:border-gray-300 transition">
                    <p class="text-xs font-bold uppercase text-gray-500">Tổng lượt hôm nay ({{ $todayLabel }})</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $summary['total'] ?? 0 }}</p>
                </a>
                <a href="{{ route('doctor.queue.index', ['status' => 'checked_in']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-indigo-200 hover:border-indigo-400 transition">
                    <p class="text-xs font-bold uppercase text-indigo-700">Đang chờ khám</p>
                    <p class="text-2xl font-extrabold text-indigo-800 mt-1">{{ $summary['checked_in'] ?? 0 }}</p>
                </a>
                <a href="{{ route('doctor.queue.index', ['status' => 'in_progress']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-blue-200 hover:border-blue-400 transition">
                    <p class="text-xs font-bold uppercase text-blue-700">Đang khám</p>
                    <p class="text-2xl font-extrabold text-blue-800 mt-1">{{ $summary['in_progress'] ?? 0 }}</p>
                </a>
                <a href="{{ route('doctor.queue.index', ['status' => 'completed']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-emerald-200 hover:border-emerald-400 transition">
                    <p class="text-xs font-bold uppercase text-emerald-700">Đã hoàn thành</p>
                    <p class="text-2xl font-extrabold text-emerald-800 mt-1">{{ $summary['completed'] ?? 0 }}</p>
                </a>
            </div>

            <!-- Trạng thái phòng khám trực tiếp & Ca trực hôm nay -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-xs border border-gray-100 space-y-3">
                    <h4 class="font-bold text-base text-gray-900">Lượt Khám Hiện Tại / Tiếp Theo</h4>
                    @if ($currentInProgress)
                        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between gap-3">
                            <div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-600 text-white whitespace-nowrap">
                                    Đang khám • STT #{{ $currentInProgress->queue_number ?? '—' }}
                                </span>
                                <div class="font-bold text-gray-900 mt-1">{{ $currentInProgress->patient?->name }}</div>
                                <div class="text-xs text-gray-600 font-mono">{{ $currentInProgress->appointment_code }} • {{ substr((string) $currentInProgress->start_time, 0, 5) }}</div>
                            </div>
                            <a href="{{ route('doctor.queue.index', ['status' => 'in_progress']) }}"
                                class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                                Xử lý &rarr;
                            </a>
                        </div>
                    @elseif ($nextCheckedIn)
                        <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200 flex items-center justify-between gap-3">
                            <div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white whitespace-nowrap">
                                    Sẵn sàng gọi • STT #{{ $nextCheckedIn->queue_number ?? '—' }}
                                </span>
                                <div class="font-bold text-gray-900 mt-1">{{ $nextCheckedIn->patient?->name }}</div>
                                <div class="text-xs text-gray-600 font-mono">{{ $nextCheckedIn->appointment_code }} • {{ substr((string) $nextCheckedIn->start_time, 0, 5) }}</div>
                            </div>
                            <a href="{{ route('doctor.queue.index', ['status' => 'checked_in']) }}"
                                class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                                Gọi khám &rarr;
                            </a>
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200/70 text-sm text-gray-500">
                            Hiện chưa có bệnh nhân nào đang chờ trong phòng khám hôm nay.
                        </div>
                    @endif
                </div>

                <div class="bg-white p-6 rounded-xl shadow-xs border border-gray-100 space-y-3">
                    <h4 class="font-bold text-base text-gray-900">Khung Giờ Trực Hôm Nay ({{ $todaySchedules->count() }} ca)</h4>
                    @if ($todaySchedules->isEmpty())
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200/70 text-sm text-gray-500">
                            Bạn không có khung giờ làm việc nào được công bố trong ngày hôm nay.
                        </div>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach ($todaySchedules as $slot)
                                <span @class([
                                    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border whitespace-nowrap',
                                    'bg-rose-50 text-rose-700 border-rose-200' => $slot->is_day_off || $slot->status === \App\Models\Schedule::STATUS_CANCELLED,
                                    'bg-amber-50 text-amber-800 border-amber-200' => ! $slot->is_day_off && $slot->status === \App\Models\Schedule::STATUS_FULL,
                                    'bg-emerald-50 text-emerald-800 border-emerald-200' => ! $slot->is_day_off && $slot->status === \App\Models\Schedule::STATUS_AVAILABLE,
                                ])>
                                    <span class="font-mono">{{ substr((string) $slot->start_time, 0, 5) }}–{{ substr((string) $slot->end_time, 0, 5) }}</span>
                                    <span class="text-[11px] opacity-80">({{ $slot->active_appointments_count }}/{{ $slot->max_patients }})</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Các tác vụ chính của Bác sĩ theo SC04 & SC07 -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <a href="{{ route('doctor.queue.index', ['status' => 'checked_in']) }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-blue-500 hover:shadow-md transition block group">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 flex items-center gap-2 group-hover:text-blue-600 transition">
                            <span
                                class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-sm font-bold">1</span>
                            Hàng Đợi Khám Bệnh Trong Ca (UC_D01)
                        </h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700">Mở ngay &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Xem danh sách bệnh nhân đã được Lễ tân tiếp nhận (<span
                            class="font-semibold text-indigo-600">Checked-in</span>) theo số thứ tự để gọi vào phòng
                        khám.</p>
                </a>

                <a href="{{ route('doctor.queue.index') }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-emerald-500 hover:shadow-md transition block group">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 flex items-center gap-2 group-hover:text-emerald-600 transition">
                            <span
                                class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-sm font-bold">2</span>
                            Tiến Trình & Hồ Sơ Triệu Chứng (UC_D02, UC_D03)
                        </h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">Xem hàng đợi &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Xem chi tiết triệu chứng bệnh nhân khai báo qua AI, cập nhật
                        trạng thái <span class="font-semibold text-amber-600">In Progress</span> và hoàn thành lượt khám
                        (<span class="font-semibold text-green-600">Completed</span>).</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
