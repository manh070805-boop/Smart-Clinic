<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-2xl text-emerald-950 leading-tight flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-11 h-11 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-2xl shadow-sm shadow-emerald-600/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </span>
                <span>Cổng Dịch Vụ Bệnh Nhân (Patient Portal)</span>
            </h2>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-full self-start sm:self-center">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Vai trò: Bệnh nhân
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Hero Chào mừng Bệnh nhân phong cách Medilab Emerald -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-900 via-emerald-800 to-teal-700 text-white p-6 sm:p-8 shadow-md">
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="space-y-1.5">
                        <span class="inline-block text-xs font-bold uppercase tracking-widest text-emerald-200">Smart Clinic Vinh &bull; Chăm Sóc Sức Khỏe Số</span>
                        <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-white">Xin chào, {{ Auth::user()->name }}</h3>
                        <p class="text-sm text-emerald-100/90 max-w-2xl">
                            Quản lý lịch khám trực tuyến, nhận gợi ý chuyên khoa từ Trợ lý AI và xuất trình mã QR tiếp nhận nhanh tại quầy Lễ tân.
                        </p>
                    </div>

                    @if (Auth::user()->hasCompleteBookingProfile())
                        <div class="inline-flex items-center gap-2.5 px-4 py-3 bg-white/15 backdrop-blur-sm text-white rounded-2xl border border-white/20 text-sm font-semibold self-start lg:self-center">
                            <svg class="w-5 h-5 text-emerald-300 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1,1 0 00-1.414-1.414L9 10.586 7.707 9.293a1,1 0 00-1.414 1.414l2 2a1,1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Hồ sơ đã đủ điều kiện đặt lịch (CCCD: {{ Auth::user()->cccd }})</span>
                        </div>
                    @else
                        <a href="{{ route('profile.edit') }}"
                            class="inline-flex items-center gap-2 px-4 py-3 bg-amber-400 hover:bg-amber-300 text-slate-950 rounded-2xl text-sm font-bold shadow-sm transition self-start lg:self-center">
                            <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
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
                <div class="p-4 sm:p-5 bg-rose-50 border border-rose-200 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                    <div class="text-sm text-rose-900">
                        <strong class="font-bold">⚠ Thông báo khẩn (LH16):</strong>
                        Bạn có <strong>{{ $stats['affected_by_leave'] }}</strong> lịch hẹn bị ảnh hưởng do bác sĩ nghỉ đột xuất. Bạn được miễn mốc 2 giờ để đổi hoặc hủy ngay lập tức.
                    </div>
                    <a href="{{ route('patient.appointments.index') }}"
                        class="inline-flex items-center justify-center px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition whitespace-nowrap">
                        Xử lý ngay &rarr;
                    </a>
                </div>
            @endif

            <!-- Thống kê nhanh của Bệnh nhân -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tổng lượt đặt</p>
                    <p class="font-display text-3xl font-extrabold text-slate-900 mt-1.5">{{ $stats['total'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-amber-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Lịch đang hoạt động</p>
                    <p class="font-display text-3xl font-extrabold text-amber-700 mt-1.5">{{ $stats['active'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-emerald-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Đã hoàn thành</p>
                    <p class="font-display text-3xl font-extrabold text-emerald-700 mt-1.5">{{ $stats['completed'] ?? 0 }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-rose-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700">Đã hủy</p>
                    <p class="font-display text-3xl font-extrabold text-rose-700 mt-1.5">{{ $stats['cancelled'] ?? 0 }}</p>
                </div>
            </div>

            <!-- Lịch hẹn sắp tới gần nhất & Kết quả khám gần nhất -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-display font-bold text-lg text-slate-900">Lịch Hẹn Sắp Tới Gần Nhất</h4>
                        <a href="{{ route('patient.appointments.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                            Xem tất cả &rarr;
                        </a>
                    </div>
                    @if ($upcomingAppointment)
                        <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/60 border border-emerald-200 space-y-2.5 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono font-extrabold text-emerald-950 bg-white px-2.5 py-0.5 rounded-lg border border-emerald-200">{{ $upcomingAppointment->appointment_code }}</span>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white whitespace-nowrap">
                                    {{ substr((string) $upcomingAppointment->start_time, 0, 5) }} &bull; {{ $upcomingAppointment->appointment_date?->format('d/m/Y') }}
                                </span>
                            </div>
                            <div class="text-slate-900 font-medium">
                                <strong>{{ $upcomingAppointment->doctor?->degree }} {{ $upcomingAppointment->doctor?->user?->name }}</strong>
                                — <span class="text-emerald-700 font-semibold">{{ $upcomingAppointment->doctor?->specialty?->specialty_name }}</span>
                            </div>
                            <div class="text-xs text-slate-500">{{ $upcomingAppointment->doctor?->clinic?->clinic_name }}</div>
                            <div class="pt-1">
                                <a href="{{ route('patient.booking.receipt', $upcomingAppointment) }}"
                                    class="inline-flex items-center text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                                    Mở phiếu hẹn điện tử QR &rarr;
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/70 text-sm text-slate-600 flex items-center justify-between gap-3">
                            <span>Hiện bạn chưa có lịch hẹn sắp tới nào.</span>
                            <a href="{{ route('patient.booking') }}"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition whitespace-nowrap">
                                Đặt lịch ngay
                            </a>
                        </div>
                    @endif
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-display font-bold text-lg text-slate-900">Kết Quả Khám Gần Nhất</h4>
                        <a href="{{ route('patient.appointments.index') }}" class="text-xs font-bold text-teal-700 hover:underline">
                            Lịch sử khám &rarr;
                        </a>
                    </div>
                    @if ($latestCompleted)
                        <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $latestCompleted->appointment_code }}</span>
                                <span class="text-xs font-medium text-slate-500">{{ $latestCompleted->appointment_date?->format('d/m/Y') }}</span>
                            </div>
                            <div class="text-xs text-slate-700 font-semibold">
                                {{ $latestCompleted->doctor?->specialty?->specialty_name }} — {{ $latestCompleted->doctor?->user?->name }}
                            </div>
                            @if ($latestCompleted->examination_note)
                                <p class="text-xs text-emerald-950 bg-emerald-50 border border-emerald-200 rounded-xl p-3 mt-1 whitespace-pre-line">
                                    {{ $latestCompleted->examination_note }}
                                </p>
                            @else
                                <p class="text-xs text-slate-500 italic">Lượt khám đã hoàn tất (không có ghi chú bổ sung).</p>
                            @endif
                        </div>
                    @else
                        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/70 text-sm text-slate-500">
                            Chưa có lượt khám hoàn tất nào được ghi nhận.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Khối chức năng chính dành cho Bệnh nhân -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="{{ route('patient.booking') }}"
                    class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80 hover:border-emerald-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-emerald-100 text-emerald-700 rounded-2xl flex items-center justify-center mb-4 group-hover:scale-105 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="font-display font-bold text-lg text-slate-900 group-hover:text-emerald-700 transition">Đặt Lịch Khám (UC_P04)</h4>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 shrink-0">Mở ngay &rarr;</span>
                    </div>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Khai báo triệu chứng để AI hỗ trợ gợi ý chuyên khoa hoặc tự chọn bác sĩ và khung giờ khám còn trống.</p>
                </a>

                <a href="{{ route('patient.appointments.index') }}"
                    class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80 hover:border-teal-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-teal-100 text-teal-700 rounded-2xl flex items-center justify-center mb-4 group-hover:scale-105 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                            </path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="font-display font-bold text-lg text-slate-900 group-hover:text-teal-700 transition">Phiếu Hẹn Của Tôi (UC_P05)</h4>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 shrink-0">Xem ngay &rarr;</span>
                    </div>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Xem mã phiếu hẹn QR điện tử, trạng thái tiếp nhận và kết quả khám bệnh đã thực hiện.</p>
                </a>

                <a href="{{ route('patient.appointments.index') }}"
                    class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80 hover:border-amber-500 hover:shadow-md transition block group">
                    <div class="w-12 h-12 bg-amber-100 text-amber-700 rounded-2xl flex items-center justify-center mb-4 group-hover:scale-105 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                            </path>
                        </svg>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="font-display font-bold text-lg text-slate-900 group-hover:text-amber-700 transition">Hủy &amp; Đổi Lịch Khám (UC_P06)</h4>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 shrink-0">Quản lý &rarr;</span>
                    </div>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Đổi sang khung giờ khác cùng chuyên khoa hoặc hủy lịch trực tuyến nếu còn trước giờ khám tối thiểu 2 giờ.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
