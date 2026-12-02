<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </span>
                Cổng Dịch Vụ Bệnh Nhân (Patient Portal)
            </h2>
            <span class="px-3 py-1 bg-emerald-100 text-emerald-800 text-sm font-semibold rounded-full">
                Vai trò: Bệnh nhân
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Thẻ chào mừng & Trạng thái hồ sơ CCCD -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-100 p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Xin chào, {{ Auth::user()->name }} 👋</h3>
                        <p class="text-sm text-gray-600 mt-1">Chào mừng bạn đến với Cổng y tế thông minh Smart Clinic
                            Vinh.</p>
                    </div>

                    @if(Auth::user()->hasCompleteBookingProfile())
                        <div
                            class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-50 text-emerald-700 rounded-lg border border-emerald-200 text-sm font-medium">
                            <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1,1 0 00-1.414-1.414L9 10.586 7.707 9.293a1,1 0 00-1.414 1.414l2 2a1,1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Hồ sơ đã đủ điều kiện đặt lịch (CCCD: {{ Auth::user()->cccd }})</span>
                        </div>
                    @else
                        <a href="{{ route('profile.edit') }}"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 rounded-lg border border-amber-300 text-sm font-medium transition">
                            <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Hồ sơ chưa có CCCD — Bấm vào đây để cập nhật (SC03)</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Cảnh báo lịch bị ảnh hưởng nghỉ đột xuất (LH16) -->
            @if (($stats['affected_by_leave'] ?? 0) > 0)
                <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                    <div class="text-sm text-rose-900">
                        <strong class="font-bold">⚠ Thông báo khẩn (LH16):</strong>
                        Bạn có <strong>{{ $stats['affected_by_leave'] }}</strong> lịch hẹn bị ảnh hưởng do bác sĩ nghỉ đột xuất. Bạn được miễn mốc 2 giờ để đổi hoặc hủy ngay lập tức.
                    </div>
                    <a href="{{ route('patient.appointments.index') }}"
                        class="inline-flex items-center justify-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                        Xử lý ngay &rarr;
                    </a>
                </div>
            @endif

            <!-- Thống kê nhanh của Bệnh nhân -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-xl shadow-xs border border-gray-100">
                    <p class="text-xs font-bold uppercase text-gray-500">Tổng lượt đặt</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['total'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-xs border border-amber-100">
                    <p class="text-xs font-bold uppercase text-amber-700">Lịch đang hoạt động</p>
                    <p class="text-2xl font-extrabold text-amber-800 mt-1">{{ $stats['active'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-xs border border-emerald-100">
                    <p class="text-xs font-bold uppercase text-emerald-700">Đã hoàn thành</p>
                    <p class="text-2xl font-extrabold text-emerald-800 mt-1">{{ $stats['completed'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-xs border border-rose-100">
                    <p class="text-xs font-bold uppercase text-rose-700">Đã hủy</p>
                    <p class="text-2xl font-extrabold text-rose-800 mt-1">{{ $stats['cancelled'] ?? 0 }}</p>
                </div>
            </div>

            <!-- Lịch hẹn sắp tới gần nhất & Kết quả khám gần nhất -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-xs border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-bold text-base text-gray-900">Lịch Hẹn Sắp Tới Gần Nhất</h4>
                        <a href="{{ route('patient.appointments.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            Xem tất cả &rarr;
                        </a>
                    </div>
                    @if ($upcomingAppointment)
                        <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200/80 space-y-2 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono font-bold text-emerald-900">{{ $upcomingAppointment->appointment_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white text-emerald-800 border border-emerald-200 whitespace-nowrap">
                                    {{ substr((string) $upcomingAppointment->start_time, 0, 5) }} • {{ $upcomingAppointment->appointment_date?->format('d/m/Y') }}
                                </span>
                            </div>
                            <div class="text-gray-800">
                                <strong>{{ $upcomingAppointment->doctor?->degree }} {{ $upcomingAppointment->doctor?->user?->name }}</strong>
                                — {{ $upcomingAppointment->doctor?->specialty?->specialty_name }}
                            </div>
                            <div class="text-xs text-gray-600">{{ $upcomingAppointment->doctor?->clinic?->clinic_name }}</div>
                            <div class="pt-1">
                                <a href="{{ route('patient.booking.receipt', $upcomingAppointment) }}"
                                    class="inline-flex items-center text-xs font-bold text-emerald-700 hover:underline">
                                    Mở phiếu hẹn điện tử &rarr;
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200/70 text-sm text-gray-600 flex items-center justify-between gap-3">
                            <span>Hiện bạn chưa có lịch hẹn sắp tới nào.</span>
                            <a href="{{ route('patient.booking') }}"
                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                                Đặt lịch ngay
                            </a>
                        </div>
                    @endif
                </div>

                <div class="bg-white p-6 rounded-xl shadow-xs border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-bold text-base text-gray-900">Kết Quả Khám Gần Nhất</h4>
                        <a href="{{ route('patient.appointments.index') }}" class="text-xs font-semibold text-blue-700 hover:underline">
                            Lịch sử khám &rarr;
                        </a>
                    </div>
                    @if ($latestCompleted)
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-gray-900">{{ $latestCompleted->appointment_code }}</span>
                                <span class="text-xs text-gray-500">{{ $latestCompleted->appointment_date?->format('d/m/Y') }}</span>
                            </div>
                            <div class="text-xs text-gray-700 font-semibold">
                                {{ $latestCompleted->doctor?->specialty?->specialty_name }} — {{ $latestCompleted->doctor?->user?->name }}
                            </div>
                            @if ($latestCompleted->examination_note)
                                <p class="text-xs text-emerald-900 bg-emerald-50 border border-emerald-200 rounded-lg p-2.5 mt-1 whitespace-pre-line">
                                    {{ $latestCompleted->examination_note }}
                                </p>
                            @else
                                <p class="text-xs text-gray-500 italic">Lượt khám đã hoàn tất (không có ghi chú bổ sung).</p>
                            @endif
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200/70 text-sm text-gray-500">
                            Chưa có lượt khám hoàn tất nào được ghi nhận.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Khối chức năng chính dành cho Bệnh nhân -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Đặt lịch khám -->
                <a href="{{ route('patient.booking') }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-emerald-500 hover:shadow-md transition block group">
                    <div
                        class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-105 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 group-hover:text-emerald-600 transition">Đặt Lịch Khám (UC_P04)</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">Mở ngay &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Khai báo triệu chứng để AI hỗ trợ gợi ý chuyên khoa hoặc tự
                        chọn bác sĩ và khung giờ khám còn trống.</p>
                </a>

                <!-- Phiếu hẹn & Lịch sử -->
                <a href="{{ route('patient.appointments.index') }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-blue-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-105 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                            </path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 group-hover:text-blue-600 transition">Phiếu Hẹn Của Tôi (UC_P05)</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700">Xem ngay &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Xem mã phiếu hẹn điện tử, trạng thái tiếp nhận và kết quả khám
                        bệnh đã thực hiện.</p>
                </a>

                <!-- Hủy / Đổi lịch -->
                <a href="{{ route('patient.appointments.index') }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-amber-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-105 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                            </path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-lg text-gray-900 group-hover:text-amber-600 transition">Hủy & Đổi Lịch Khám (UC_P06)</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-amber-50 text-amber-700">Quản lý &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Đổi sang khung giờ khác cùng chuyên khoa hoặc hủy lịch trực
                        tuyến nếu còn trước giờ khám tối thiểu 2 giờ.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>