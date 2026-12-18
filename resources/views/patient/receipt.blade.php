<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-2xl text-emerald-950 leading-tight flex items-center gap-3">
                <span
                    class="inline-flex items-center justify-center w-11 h-11 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-2xl shadow-sm shadow-emerald-600/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </span>
                <span>Phiếu Hẹn Khám Bệnh Điện Tử</span>
            </h2>
            <a href="{{ route('patient.dashboard') }}"
                class="px-4 py-2 bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border border-slate-200 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                &larr; Về Tổng Quan
            </a>
        </div>
    </x-slot>

    @php
        $statusMeta = match ($appointment->status) {
            \App\Models\Appointment::STATUS_PENDING => [
                'label' => 'Chờ tiếp nhận',
                'header' => 'from-emerald-800 via-emerald-600 to-teal-600',
                'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
            ],
            \App\Models\Appointment::STATUS_CHECKED_IN => [
                'label' => 'Đã tiếp nhận (Check-in)',
                'header' => 'from-teal-800 via-emerald-700 to-cyan-700',
                'badge' => 'bg-sky-50 text-sky-800 border-sky-200',
            ],
            \App\Models\Appointment::STATUS_IN_PROGRESS => [
                'label' => 'Đang khám bệnh',
                'header' => 'from-emerald-700 to-cyan-600',
                'badge' => 'bg-sky-50 text-sky-800 border-sky-200',
            ],
            \App\Models\Appointment::STATUS_COMPLETED => [
                'label' => 'Đã hoàn thành',
                'header' => 'from-emerald-700 to-green-600',
                'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            ],
            \App\Models\Appointment::STATUS_CANCELLED => [
                'label' => 'Đã hủy',
                'header' => 'from-rose-700 to-red-600',
                'badge' => 'bg-rose-50 text-rose-800 border-rose-200',
            ],
            default => [
                'label' => $appointment->status,
                'header' => 'from-slate-700 to-slate-600',
                'badge' => 'bg-slate-50 text-slate-800 border-slate-200',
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
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 print:max-w-none print:px-0 print:space-y-4">
            @if (session('success'))
                <div
                    class="no-print print:hidden p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center gap-3 shadow-sm">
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
                    class="p-4 bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <strong>⚠ Bác sĩ nghỉ đột xuất:</strong>
                        Ca khám này đã đóng. Bạn được phép đổi sang khung giờ khác hoặc hủy ngay lập tức (miễn mốc 2 giờ).
                    </div>
                    <a href="{{ route('patient.appointments.index') }}"
                        class="no-print print:hidden px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition whitespace-nowrap">
                        Đổi / Hủy lịch &rarr;
                    </a>
                </div>
            @endif

            <!-- Phiếu hẹn điện tử Medilab Pass -->
            <div class="print-card bg-white overflow-hidden shadow-lg rounded-3xl border border-emerald-100">
                <!-- Header phiếu -->
                <div
                    class="bg-gradient-to-r {{ $statusMeta['header'] }} px-6 sm:px-8 py-6 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-emerald-100 font-bold">Smart Clinic &bull;
                            Phiếu Xác Nhận Lịch Khám</p>
                        <div class="flex flex-wrap items-center gap-3 mt-1.5">
                            <h3 class="text-2xl sm:text-3xl font-extrabold font-mono tracking-wide text-white">
                                {{ $appointment->appointment_code }}
                            </h3>
                            <button type="button" @click="copyCode(@js($appointment->appointment_code))"
                                class="no-print print:hidden inline-flex items-center gap-1 px-3 py-1 bg-white/15 hover:bg-white/25 text-white text-xs font-semibold rounded-full border border-white/25 transition whitespace-nowrap">
                                <span x-text="copied ? '✓ Đã sao chép' : 'Sao chép mã'">Sao chép mã</span>
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                        @if ($appointment->queue_number)
                            <span
                                class="inline-flex items-center px-3.5 py-1.5 bg-white/20 text-white border border-white/30 text-xs font-extrabold rounded-full font-mono whitespace-nowrap">
                                STT #{{ $appointment->queue_number }}
                            </span>
                        @endif
                        <span
                            class="inline-flex items-center px-3.5 py-1.5 border {{ $statusMeta['badge'] }} text-xs font-bold rounded-full shadow-sm whitespace-nowrap">
                            {{ $statusMeta['label'] }}
                        </span>
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-6">
                    <!-- Thông tin thời gian, bệnh nhân & Mã QR Check-in -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pb-6 border-b border-slate-100 items-start">
                        <div class="space-y-2.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Thông Tin Lịch Khám
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Cơ sở:</span>
                                <strong
                                    class="text-slate-900">{{ $appointment->doctor?->clinic?->clinic_name }}</strong>
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Chuyên khoa:</span>
                                <strong
                                    class="text-emerald-700">{{ $appointment->doctor?->specialty?->specialty_name }}</strong>
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Bác sĩ phụ trách:</span>
                                <strong class="text-slate-900">{{ $appointment->doctor?->user?->name }}</strong>
                                <span class="text-xs text-slate-500">({{ $appointment->doctor?->degree }})</span>
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Ngày khám:</span>
                                <strong class="text-emerald-800 font-mono bg-emerald-50 px-2 py-0.5 rounded-md">
                                    {{ $appointment->appointment_date?->format('d/m/Y') }}
                                </strong>
                            </p>
                            @if ($appointment->queue_number)
                                <div class="pt-1">
                                    <span
                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-sm font-bold shadow-xs">
                                        <span>Số thứ tự khám:</span>
                                        <span class="font-mono text-base">#{{ $appointment->queue_number }}</span>
                                    </span>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        Khám tuần tự theo STT (ai đăng ký/bốc số trước được ưu tiên trước).
                                    </p>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Thông Tin Bệnh Nhân
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Họ và tên:</span>
                                <strong class="text-slate-900">{{ $appointment->patient?->name }}</strong>
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Số CCCD:</span>
                                <strong class="font-mono text-slate-900">{{ $appointment->patient?->cccd }}</strong>
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Số điện thoại:</span>
                                <strong class="font-mono text-slate-900">{{ $appointment->patient?->phone }}</strong>
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="text-slate-500">Ngày sinh:</span>
                                <strong
                                    class="text-slate-900">{{ $appointment->patient?->dob?->format('d/m/Y') }}</strong>
                            </p>
                        </div>

                        <!-- Khối Mã QR Check-in nhanh -->
                        @php($qrPngDataUri = \App\Support\QrCodeSvg::generatePngDataUri($appointment->appointment_code, 8, 4))
                        <div
                            class="flex flex-col items-center justify-center p-4 bg-emerald-50/50 rounded-2xl border border-emerald-200/80 text-center">
                            <div class="bg-white p-2 rounded-xl border border-emerald-100 shadow-sm">
                                <img src="{{ $qrPngDataUri }}"
                                    alt="Mã QR phiếu hẹn {{ $appointment->appointment_code }}"
                                    data-qr-value="{{ $appointment->appointment_code }}" width="144" height="144"
                                    class="block w-36 h-36" style="image-rendering: pixelated;">
                            </div>
                            <p class="text-[11px] font-bold text-emerald-950 mt-2.5 font-mono">
                                {{ $appointment->appointment_code }}
                            </p>
                            <p class="text-[11px] text-slate-600 mt-0.5">Xuất trình mã QR tại quầy Lễ tân</p>
                            <a href="{{ $qrPngDataUri }}" download="qr-{{ $appointment->appointment_code }}.png"
                                class="no-print print:hidden mt-2.5 inline-flex items-center gap-1 px-3 py-1.5 bg-white hover:bg-emerald-600 hover:text-white text-emerald-700 border border-emerald-200 text-[11px] font-bold rounded-xl transition whitespace-nowrap">
                                ⬇ Tải ảnh QR (.png)
                            </a>
                        </div>
                    </div>

                    @if ($appointment->symptom_description)
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 space-y-1.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Triệu chứng đã khai báo</p>
                            <p class="text-sm text-slate-800">{{ $appointment->symptom_description }}</p>
                        </div>
                    @endif

                    @if ($appointment->examination_note)
                        <div class="bg-emerald-50 p-4 rounded-2xl border border-emerald-200 space-y-1.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Kết quả khám &amp; Dặn dò
                                của Bác sĩ</p>
                            <p class="text-sm text-emerald-950 whitespace-pre-line">{{ $appointment->examination_note }}</p>
                        </div>
                    @endif

                    @if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED && $appointment->cancel_reason)
                        <div class="bg-rose-50 p-4 rounded-2xl border border-rose-200 space-y-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-rose-700">Lý do hủy lịch</p>
                            <p class="text-sm text-rose-900">{{ $appointment->cancel_reason }}</p>
                        </div>
                    @endif

                    @if ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                        <div
                            class="bg-amber-50/80 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900 space-y-1">
                            <p class="font-bold">Lưu ý quan trọng trước khi đến khám:</p>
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
                        <div class="bg-sky-50 border border-sky-200 rounded-2xl p-4 text-xs text-sky-900">
                            <strong>Đã tiếp nhận tại quầy:</strong> Vui lòng ngồi chờ tại khu vực phòng khám của
                            <strong>{{ $appointment->doctor?->user?->name }}</strong> và chú ý số thứ tự
                            <strong>#{{ $appointment->queue_number }}</strong>.
                        </div>
                    @endif

                    <div class="hidden print:block pt-3 border-t border-slate-200 text-xs text-slate-500">
                        Phiếu in từ hệ thống Đặt lịch khám bệnh Smart Clinic lúc {{ now()->format('H:i d/m/Y') }}.
                    </div>

                    <div class="no-print print:hidden flex flex-wrap items-center justify-between gap-3 pt-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" onclick="window.print()"
                                class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                                    </path>
                                </svg>
                                In phiếu hẹn
                            </button>
                            <a href="{{ route('patient.booking') }}"
                                class="px-4 py-2.5 bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border border-slate-200 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                                + Đặt thêm lịch khác
                            </a>
                            <a href="{{ route('patient.appointments.index') }}"
                                class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                                Lịch sử &amp; Quản lý lịch hẹn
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