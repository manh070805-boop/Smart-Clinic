<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </span>
                Phiếu Hẹn Khám Bệnh Điện Tử
            </h2>
            <a href="{{ route('patient.dashboard') }}"
                class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition whitespace-nowrap">
                &larr; Về Trang Chủ
            </a>
        </div>
    </x-slot>

    @php
        $statusMeta = match ($appointment->status) {
            \App\Models\Appointment::STATUS_PENDING => [
                'label' => 'Chờ tiếp nhận',
                'header' => 'from-emerald-600 to-teal-600',
                'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
            ],
            \App\Models\Appointment::STATUS_CHECKED_IN => [
                'label' => 'Đã tiếp nhận (Check-in)',
                'header' => 'from-indigo-600 to-blue-600',
                'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            ],
            \App\Models\Appointment::STATUS_IN_PROGRESS => [
                'label' => 'Đang khám bệnh',
                'header' => 'from-blue-600 to-sky-600',
                'badge' => 'bg-blue-50 text-blue-800 border-blue-200',
            ],
            \App\Models\Appointment::STATUS_COMPLETED => [
                'label' => 'Đã hoàn thành',
                'header' => 'from-emerald-600 to-green-600',
                'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            ],
            \App\Models\Appointment::STATUS_CANCELLED => [
                'label' => 'Đã hủy',
                'header' => 'from-rose-600 to-red-600',
                'badge' => 'bg-rose-50 text-rose-800 border-rose-200',
            ],
            default => [
                'label' => $appointment->status,
                'header' => 'from-gray-600 to-slate-600',
                'badge' => 'bg-gray-50 text-gray-800 border-gray-200',
            ],
        };
    @endphp

    <div class="py-8 print:py-0" x-data="{
        copied: false,
        copyCode(code) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code);
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            }
        }
    }">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6 print:max-w-none print:px-0 print:space-y-4">
            @if (session('success'))
                <div
                    class="no-print print:hidden p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-3 shadow-sm">
                    <svg class="w-6 h-6 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="font-semibold text-sm">{{ session('success') }}</span>
                </div>
            @endif

            @if ($appointment->is_affected_by_leave && $appointment->status === \App\Models\Appointment::STATUS_PENDING)
                <div
                    class="p-4 bg-rose-50 border border-rose-200 text-rose-900 rounded-xl text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <strong>⚠ Bác sĩ nghỉ đột xuất (LH16):</strong>
                        Ca khám này đã đóng. Bạn được phép đổi sang khung giờ khác hoặc hủy ngay lập tức (miễn mốc 2 giờ).
                    </div>
                    <a href="{{ route('patient.appointments.index') }}"
                        class="no-print print:hidden px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition whitespace-nowrap">
                        Đổi / Hủy lịch &rarr;
                    </a>
                </div>
            @endif

            <!-- Phiếu hẹn điện tử -->
            <div class="print-card bg-white overflow-hidden shadow-md sm:rounded-2xl border border-gray-200/80">
                <!-- Header phiếu -->
                <div
                    class="bg-gradient-to-r {{ $statusMeta['header'] }} px-6 py-5 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-white/80 font-semibold">Smart Clinic — Phiếu Xác
                            Nhận Lịch Khám</p>
                        <div class="flex flex-wrap items-center gap-2.5 mt-1">
                            <h3 class="text-2xl font-extrabold font-mono tracking-wide">
                                {{ $appointment->appointment_code }}
                            </h3>
                            <button type="button" @click="copyCode(@js($appointment->appointment_code))"
                                class="no-print print:hidden inline-flex items-center gap-1 px-2.5 py-1 bg-white/15 hover:bg-white/25 text-white text-xs font-semibold rounded-lg border border-white/25 transition whitespace-nowrap">
                                <span x-text="copied ? '✓ Đã sao chép' : 'Sao chép mã'">Sao chép mã</span>
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                        @if ($appointment->queue_number)
                            <span
                                class="inline-flex items-center px-3 py-1.5 bg-white/20 text-white border border-white/30 text-xs font-extrabold rounded-full font-mono whitespace-nowrap">
                                STT #{{ $appointment->queue_number }}
                            </span>
                        @endif
                        <span
                            class="inline-flex items-center px-3.5 py-1.5 border {{ $statusMeta['badge'] }} text-xs font-bold rounded-full shadow-sm whitespace-nowrap">
                            {{ $statusMeta['label'] }}
                        </span>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    <!-- Thông tin thời gian, bệnh nhân & Mã QR Check-in -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pb-6 border-b border-gray-100 items-start">
                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Thông Tin Lịch Khám</p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Cơ sở:</span>
                                <strong class="text-gray-900">{{ $appointment->doctor?->clinic?->clinic_name }}</strong>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Chuyên khoa:</span>
                                <strong
                                    class="text-emerald-700">{{ $appointment->doctor?->specialty?->specialty_name }}</strong>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Bác sĩ phụ trách:</span>
                                <strong class="text-gray-900">{{ $appointment->doctor?->user?->name }}</strong>
                                <span class="text-xs text-gray-500">({{ $appointment->doctor?->degree }})</span>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Ngày & Giờ khám:</span>
                                <strong class="text-indigo-700 font-mono">
                                    {{ $appointment->appointment_date?->format('d/m/Y') }} —
                                    {{ substr((string) $appointment->start_time, 0, 5) }}
                                </strong>
                            </p>
                            @if ($appointment->queue_number)
                                <p class="text-sm text-gray-700">
                                    <span class="text-gray-500">Số thứ tự hàng đợi:</span>
                                    <strong class="font-mono text-indigo-700">#{{ $appointment->queue_number }}</strong>
                                </p>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Thông Tin Bệnh Nhân</p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Họ và tên:</span>
                                <strong class="text-gray-900">{{ $appointment->patient?->name }}</strong>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Số CCCD:</span>
                                <strong class="font-mono text-gray-900">{{ $appointment->patient?->cccd }}</strong>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Số điện thoại:</span>
                                <strong class="font-mono text-gray-900">{{ $appointment->patient?->phone }}</strong>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="text-gray-500">Ngày sinh:</span>
                                <strong
                                    class="text-gray-900">{{ $appointment->patient?->dob?->format('d/m/Y') }}</strong>
                            </p>
                        </div>

                        <!-- Khối Mã QR Check-in nhanh (Ảnh PNG sắc nét) -->
                        @php($qrPngDataUri = \App\Support\QrCodeSvg::generatePngDataUri($appointment->appointment_code, 8, 4))
                        <div
                            class="flex flex-col items-center justify-center p-3.5 bg-gray-50 rounded-xl border border-gray-200 text-center">
                            <div class="bg-white p-1.5 rounded-lg border border-gray-200 shadow-xs">
                                <img src="{{ $qrPngDataUri }}"
                                    alt="Mã QR phiếu hẹn {{ $appointment->appointment_code }}"
                                    data-qr-value="{{ $appointment->appointment_code }}"
                                    width="144"
                                    height="144"
                                    class="block w-36 h-36"
                                    style="image-rendering: pixelated;">
                            </div>
                            <p class="text-[11px] font-bold text-gray-700 mt-2 font-mono">
                                {{ $appointment->appointment_code }}</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Xuất trình mã QR tại quầy Lễ tân</p>
                            <a href="{{ $qrPngDataUri }}"
                                download="qr-{{ $appointment->appointment_code }}.png"
                                class="no-print print:hidden mt-2 inline-flex items-center gap-1 px-2.5 py-1 bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold rounded-lg transition whitespace-nowrap">
                                ⬇ Tải ảnh QR (.png)
                            </a>
                        </div>
                    </div>

                    <!-- Triệu chứng đã khai báo -->
                    @if ($appointment->symptom_description)
                        <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-1.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Triệu chứng đã khai báo</p>
                            <p class="text-sm text-gray-800">{{ $appointment->symptom_description }}</p>
                        </div>
                    @endif

                    <!-- Kết quả khám & Dặn dò (nếu Bác sĩ đã hoàn tất) -->
                    @if ($appointment->examination_note)
                        <div class="bg-emerald-50 p-4 rounded-xl border border-emerald-200 space-y-1.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Kết quả khám & Dặn dò của
                                Bác sĩ</p>
                            <p class="text-sm text-emerald-950 whitespace-pre-line">{{ $appointment->examination_note }}</p>
                        </div>
                    @endif

                    <!-- Lý do hủy (nếu đã hủy) -->
                    @if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED && $appointment->cancel_reason)
                        <div class="bg-rose-50 p-4 rounded-xl border border-rose-200 space-y-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-rose-700">Lý do hủy lịch</p>
                            <p class="text-sm text-rose-900">{{ $appointment->cancel_reason }}</p>
                        </div>
                    @endif

                    <!-- Hướng dẫn khi đến khám (chỉ hiện khi chưa hoàn tất/hủy) -->
                    @if ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-800 space-y-1">
                            <p class="font-bold">Lưu ý quan trọng (Theo quy định SC03 / SC04):</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                <li>Vui lòng mang theo <strong>CCCD</strong> và đến quầy Lễ tân trước giờ hẹn 10–15 phút để
                                    làm thủ tục tiếp nhận (Check-in).</li>
                                <li>Nếu đến muộn quá <strong>15 phút</strong> so với giờ hẹn, hệ thống có thể đánh dấu vắng
                                    mặt (No-show).</li>
                                <li>Bạn có thể hủy hoặc đổi lịch trực tuyến miễn phí trước giờ khám tối thiểu <strong>2
                                        giờ</strong> (miễn mốc 2 giờ nếu bác sĩ nghỉ đột xuất).</li>
                            </ul>
                        </div>
                    @elseif ($appointment->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 text-xs text-indigo-900">
                            <strong>Đã tiếp nhận tại quầy:</strong> Vui lòng ngồi chờ tại khu vực phòng khám của
                            <strong>{{ $appointment->doctor?->user?->name }}</strong> và chú ý số thứ tự
                            <strong>#{{ $appointment->queue_number }}</strong>.
                        </div>
                    @endif

                    <div class="hidden print:block pt-3 border-t border-gray-200 text-xs text-gray-500">
                        Phiếu in từ hệ thống Đặt lịch khám bệnh Smart Clinic lúc {{ now()->format('H:i d/m/Y') }}.
                    </div>

                    <div class="no-print print:hidden flex flex-wrap items-center justify-between gap-3 pt-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="window.print()"
                                class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                                    </path>
                                </svg>
                                In phiếu hẹn
                            </button>
                            <a href="{{ route('patient.booking') }}"
                                class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                                + Đặt thêm lịch khác
                            </a>
                            <a href="{{ route('patient.appointments.index') }}"
                                class="px-4 py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                                Lịch sử & Quản lý lịch hẹn
                            </a>
                        </div>
                        <a href="{{ route('patient.dashboard') }}"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                            Về Bảng Điều Khiển
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>