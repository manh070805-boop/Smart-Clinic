<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-10 h-10 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">
                        </path>
                    </svg>
                </span>
                Quầy Tiếp Đón
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('receptionist.dashboard') }}"
                    class="px-4 py-2 bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 text-sm font-semibold rounded-xl transition">
                    &larr; Tổng quan tiếp đón
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="{
        activeTab: @js($activeTab),
        walkInModalOpen: @js((bool) old('walk_in_form')),
        walkInSlots: @js($walkInSlotsData),
        walkInSpecialtyId: '',
        walkInDoctorId: '',
        walkInDate: '',
        walkInScheduleId: @js((string) old('schedule_id', '')),

        init() {
            this.initWalkInPicker();
        },

        initWalkInPicker() {
            if (this.walkInSlots.length === 0) return;

            if (this.walkInScheduleId) {
                const existing = this.walkInSlots.find(s => String(s.schedule_id) === String(this.walkInScheduleId));
                if (existing) {
                    this.walkInSpecialtyId = String(existing.specialty_id || '');
                    this.walkInDoctorId = String(existing.doctor_id || '');
                    this.walkInDate = existing.work_date || '';
                    return;
                }
            }

            const first = this.walkInSlots[0];
            this.walkInSpecialtyId = String(first.specialty_id || '');
            this.walkInDoctorId = String(first.doctor_id || '');
            this.walkInDate = first.work_date || '';
        },

        get walkInSpecialties() {
            const seen = new Map();
            for (const s of this.walkInSlots) {
                const key = String(s.specialty_id || '');
                if (key && !seen.has(key)) {
                    seen.set(key, { id: key, name: s.specialty_name });
                }
            }
            return Array.from(seen.values());
        },

        get walkInDoctors() {
            const seen = new Map();
            for (const s of this.walkInSlots) {
                if (this.walkInSpecialtyId && String(s.specialty_id) !== String(this.walkInSpecialtyId)) continue;
                const key = String(s.doctor_id || '');
                if (key && !seen.has(key)) {
                    seen.set(key, { id: key, name: s.doctor_name, specialty_name: s.specialty_name });
                }
            }
            return Array.from(seen.values());
        },

        get walkInDates() {
            const seen = new Map();
            for (const s of this.walkInSlots) {
                if (this.walkInSpecialtyId && String(s.specialty_id) !== String(this.walkInSpecialtyId)) continue;
                if (this.walkInDoctorId && String(s.doctor_id) !== String(this.walkInDoctorId)) continue;
                if (s.work_date && !seen.has(s.work_date)) {
                    seen.set(s.work_date, { value: s.work_date, label: s.work_date_label });
                }
            }
            return Array.from(seen.values());
        },

        get filteredWalkInSlots() {
            return this.walkInSlots.filter(s =>
                (!this.walkInSpecialtyId || String(s.specialty_id) === String(this.walkInSpecialtyId)) &&
                (!this.walkInDoctorId || String(s.doctor_id) === String(this.walkInDoctorId)) &&
                (!this.walkInDate || s.work_date === this.walkInDate)
            );
        },

        get walkInMorningSlots() {
            return this.filteredWalkInSlots.filter(s => s.period === 'morning');
        },

        get walkInAfternoonSlots() {
            return this.filteredWalkInSlots.filter(s => s.period === 'afternoon');
        },

        get selectedWalkInSlot() {
            return this.walkInSlots.find(s => String(s.schedule_id) === String(this.walkInScheduleId)) || null;
        },

        onWalkInSpecialtyChange() {
            const docs = this.walkInDoctors;
            this.walkInDoctorId = docs.length > 0 ? docs[0].id : '';
            this.onWalkInDoctorChange();
        },

        onWalkInDoctorChange() {
            const dates = this.walkInDates;
            if (!dates.some(d => d.value === this.walkInDate)) {
                this.walkInDate = dates.length > 0 ? dates[0].value : '';
            }
            this.walkInScheduleId = '';
        },

        qrModalOpen: false,
        qrCodeInput: '',
        qrBusy: false,
        qrCameraActive: false,
        qrStatusType: '',
        qrStatusMessage: '',
        qrLastResult: null,
        qrStream: null,
        qrTimer: null,

        async openQrCamera() {
            this.qrModalOpen = true;
            this.qrStatusType = '';
            this.qrStatusMessage = '';
            this.qrLastResult = null;
            await this.$nextTick();
            this.startCamera();
        },

        closeQrModal() {
            this.stopCamera();
            this.qrModalOpen = false;
        },

        async startCamera() {
            this.stopCamera();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.qrStatusType = 'error';
                this.qrStatusMessage = 'Trình duyệt hoặc kết nối HTTP hiện tại không hỗ trợ bật Camera. Bạn có thể dùng nút Chọn ảnh QR bên dưới hoặc quét bằng máy quét mã vạch.';
                return;
            }

            try {
                this.qrStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment' }
                });
                const video = this.$refs.qrVideo;
                if (!video) return;
                video.srcObject = this.qrStream;
                await video.play();
                this.qrCameraActive = true;
                this.qrStatusType = 'info';
                this.qrStatusMessage = 'Đưa mã QR trên điện thoại hoặc phiếu in của bệnh nhân vào giữa khung hình...';

                this.qrTimer = setInterval(() => this.scanVideoFrame(), 220);
            } catch (err) {
                this.qrCameraActive = false;
                this.qrStatusType = 'error';
                this.qrStatusMessage = 'Không thể truy cập Camera (chưa cấp quyền hoặc máy không có webcam). Hãy dùng nút Chọn ảnh phiếu QR để quét thử ngay.';
            }
        },

        stopCamera() {
            if (this.qrTimer) {
                clearInterval(this.qrTimer);
                this.qrTimer = null;
            }
            if (this.qrStream) {
                this.qrStream.getTracks().forEach(t => t.stop());
                this.qrStream = null;
            }
            this.qrCameraActive = false;
        },

        scanVideoFrame() {
            const video = this.$refs.qrVideo;
            const canvas = this.$refs.qrCanvas;
            if (!video || !canvas || !this.qrCameraActive || this.qrBusy || video.readyState !== video.HAVE_ENOUGH_DATA) {
                return;
            }

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

            if (typeof window.jsQR === 'function') {
                const decoded = window.jsQR(imageData.data, imageData.width, imageData.height, {
                    inversionAttempts: 'dontInvert'
                });
                if (decoded && decoded.data) {
                    this.stopCamera();
                    this.qrCodeInput = decoded.data.trim();
                    this.submitQrCode(decoded.data.trim());
                }
            }
        },

        decodeImageFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            event.target.value = '';

            this.qrModalOpen = true;
            this.stopCamera();
            this.qrStatusType = 'info';
            this.qrStatusMessage = 'Đang đọc mã QR từ hình ảnh...';
            this.qrLastResult = null;

            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = this.$refs.qrCanvas;
                    if (!canvas) return;
                    canvas.width = img.width;
                    canvas.height = img.height;
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(img, 0, 0);
                    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

                    const decoded = typeof window.jsQR === 'function'
                        ? window.jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'attemptBoth' })
                        : null;

                    if (decoded && decoded.data) {
                        this.qrCodeInput = decoded.data.trim();
                        this.submitQrCode(decoded.data.trim());
                    } else {
                        this.qrStatusType = 'error';
                        this.qrStatusMessage = 'Không nhận diện được mã QR trong hình ảnh này. Vui lòng chụp rõ nét hơn hoặc nhập mã SC-... trực tiếp.';
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        async submitQrCode(code) {
            const trimmed = (code || '').trim();
            if (!trimmed || this.qrBusy) return;

            this.qrBusy = true;
            this.qrStatusType = 'info';
            this.qrStatusMessage = 'Đang xác nhận tiếp nhận phiếu ' + trimmed + '...';
            this.qrLastResult = null;

            try {
                const response = await fetch('{{ route('receptionist.checkin.qr') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ qr_code: trimmed })
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok || !payload.success) {
                    let msg = payload?.message || 'Không thể tiếp nhận phiếu hẹn này.';
                    if (payload?.errors) {
                        const firstErr = Object.values(payload.errors)[0];
                        if (Array.isArray(firstErr) && firstErr.length > 0) {
                            msg = firstErr[0];
                        }
                    }
                    this.qrStatusType = 'error';
                    this.qrStatusMessage = msg;
                    return;
                }

                this.qrLastResult = payload.data || null;
                this.qrStatusType = payload.already_checked_in ? 'warning' : 'success';
                this.qrStatusMessage = payload.message || 'Tiếp nhận thành công!';
            } catch (e) {
                this.qrStatusType = 'error';
                this.qrStatusMessage = 'Lỗi kết nối máy chủ khi quét mã QR. Vui lòng thử lại.';
            } finally {
                this.qrBusy = false;
            }
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Thông báo thành công -->
            @if (session('success'))
                <div
                    class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-3 shadow-sm">
                    <svg class="w-6 h-6 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="font-semibold text-sm">{{ session('success') }}</span>
                </div>
            @endif

            <!-- Thông báo lỗi -->
            @if ($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl space-y-1 shadow-sm">
                    <div class="font-bold text-sm flex items-center gap-2">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span>Không thể thực hiện thao tác:</span>
                    </div>
                    <ul class="list-disc list-inside text-sm pl-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Thống kê nhanh trong ngày -->
            <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-slate-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Tổng lịch hẹn</p>
                    <p class="font-display text-2xl font-extrabold text-gray-900 mt-1">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-amber-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Chờ tiếp nhận</p>
                    <p class="font-display text-2xl font-extrabold text-amber-700 mt-1">{{ $summary['pending'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-sky-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-600">Đã Check-in</p>
                    <p class="font-display text-2xl font-extrabold text-sky-700 mt-1">{{ $summary['checked_in'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-emerald-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Đang / Đã khám</p>
                    <p class="font-display text-2xl font-extrabold text-emerald-700 mt-1">
                        {{ $summary['in_progress'] + $summary['completed'] }}
                    </p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-rose-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-600">Đã hủy / Vắng</p>
                    <p class="font-display text-2xl font-extrabold text-rose-700 mt-1">{{ $summary['cancelled'] }}</p>
                </div>
                <button type="button" @click="activeTab = 'affected'"
                    class="text-left bg-amber-50 hover:bg-amber-100 p-4 rounded-2xl shadow-theme-xs border border-amber-200 transition">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Ca nghỉ đột xuất</p>
                    <p class="font-display text-2xl font-extrabold text-amber-900 mt-1 flex items-center justify-between">
                        <span>{{ $affectedAppointments->count() }}</span>
                        <span class="text-xs font-semibold underline">Xem &rarr;</span>
                    </p>
                </button>
            </div>

            <!-- Khối Quét QR Tiếp Nhận Nhanh 1 bước tại quầy (Cách 2 song song thủ công — UC_R02) -->
            <div class="bg-gradient-to-r from-emerald-50/90 via-white to-teal-50/80 p-5 rounded-2xl shadow-theme-xs border border-emerald-200/80">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-600 text-white whitespace-nowrap">
                                CÁCH 2 · TIẾP NHẬN NHANH 1 BƯỚC
                            </span>
                            <h3 class="font-display font-bold text-base text-gray-900">Quét Mã QR Phiếu Hẹn Để Tiếp Nhận Ngay</h3>
                        </div>
                        <p class="text-xs text-gray-600">
                            Dùng máy quét mã vạch/QR USB, bật Camera laptop/điện thoại hoặc chọn ảnh chụp phiếu QR — hệ thống tự động đổi trạng thái sang <strong>Đã tiếp nhận (Check-in)</strong> và cấp <strong>STT hàng đợi</strong> ngay lập tức.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('receptionist.checkin.qr') }}"
                            class="flex items-center gap-2 w-full sm:w-auto">
                            @csrf
                            <label for="qr_code_input" class="sr-only">Mã QR phiếu hẹn</label>
                            <input type="text" id="qr_code_input" name="qr_code" x-model="qrCodeInput" required
                                placeholder="Quét hoặc dán mã SC-..."
                                class="w-full sm:w-56 rounded-xl border-emerald-300 text-sm font-mono focus:border-emerald-500 focus:ring-emerald-500 bg-white">
                            <button type="submit"
                                class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                                ✓ Tiếp nhận QR
                            </button>
                        </form>

                        <button type="button" @click="openQrCamera()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Quét bằng Camera
                        </button>

                        <label
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-gray-700 border border-slate-300 text-xs font-bold rounded-xl shadow-sm transition cursor-pointer whitespace-nowrap">
                            <span>Chọn ảnh QR</span>
                            <input type="file" accept="image/*" class="hidden" @change="decodeImageFile($event)">
                        </label>

                        <button type="button" @click="walkInModalOpen = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                            + Đặt lịch vãng lai (Walk-in)
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Đặt lịch Vãng lai tại Quầy (Walk-in Booking — Task 16 / SC23) -->
            <div x-show="walkInModalOpen" style="display: none;"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4"
                @keydown.escape.window="walkInModalOpen = false">
                <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
                    <div class="px-6 py-4 bg-gradient-to-r from-amber-600 to-orange-600 text-white flex items-center justify-between">
                        <div>
                            <h3 class="font-display font-bold text-base">Đặt Lịch Vãng Lai Tại Quầy (Walk-in Booking)</h3>
                            <p class="text-xs text-amber-100">Nhập CCCD bệnh nhân cũ (tự nhận hồ sơ) hoặc tạo mới nhanh và tùy chọn Check-in cấp STT ngay</p>
                        </div>
                        <button type="button" @click="walkInModalOpen = false"
                            class="px-2.5 py-1 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold">
                            Đóng ✕
                        </button>
                    </div>

                    <form method="POST" action="{{ route('receptionist.walk-in.store') }}" class="p-6 space-y-4 overflow-y-auto">
                        @csrf
                        <input type="hidden" name="walk_in_form" value="1">
                        <input type="hidden" name="schedule_id" :value="walkInScheduleId" required>

                        @if ($errors->any() && old('walk_in_form'))
                            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
                                <p class="font-bold">Không thể tạo lịch vãng lai — vui lòng kiểm tra lại:</p>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Bước 1: Bộ chọn Chuyên khoa -> Bác sĩ -> Ngày -> Lưới khung giờ trực quan -->
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                                    1. Chọn Bác sĩ &amp; Khung giờ khám trống *
                                </span>
                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full"
                                    x-text="filteredWalkInSlots.length + ' khung giờ trống'"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label for="walkin_specialty" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Chuyên khoa</label>
                                    <select id="walkin_specialty" x-model="walkInSpecialtyId" @change="onWalkInSpecialtyChange()"
                                        class="w-full rounded-xl border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:border-amber-500 focus:ring-amber-500">
                                        <option value="">Tất cả chuyên khoa</option>
                                        <template x-for="sp in walkInSpecialties" :key="sp.id">
                                            <option :value="sp.id" :selected="String(sp.id) === String(walkInSpecialtyId)" x-text="sp.name"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label for="walkin_doctor" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Bác sĩ phụ trách</label>
                                    <select id="walkin_doctor" x-model="walkInDoctorId" @change="onWalkInDoctorChange()"
                                        class="w-full rounded-xl border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:border-amber-500 focus:ring-amber-500">
                                        <template x-for="doc in walkInDoctors" :key="doc.id">
                                            <option :value="doc.id" :selected="String(doc.id) === String(walkInDoctorId)" x-text="doc.name"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label for="walkin_date" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Ngày khám</label>
                                    <select id="walkin_date" x-model="walkInDate" @change="walkInScheduleId = ''"
                                        class="w-full rounded-xl border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:border-amber-500 focus:ring-amber-500">
                                        <template x-for="d in walkInDates" :key="d.value">
                                            <option :value="d.value" :selected="d.value === walkInDate" x-text="d.label"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <!-- Lưới khung giờ Sáng / Chiều -->
                            <div class="space-y-3" x-show="filteredWalkInSlots.length > 0">
                                <div x-show="walkInMorningSlots.length > 0">
                                    <p class="text-[11px] font-bold uppercase text-amber-700 mb-1.5">Buổi sáng</p>
                                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                                        <template x-for="slot in walkInMorningSlots" :key="slot.schedule_id">
                                            <button type="button"
                                                @click="walkInScheduleId = String(slot.schedule_id)"
                                                :class="String(walkInScheduleId) === String(slot.schedule_id)
                                                    ? 'bg-amber-600 text-white border-amber-600 shadow-sm ring-2 ring-amber-200'
                                                    : 'bg-white text-slate-700 border-slate-200 hover:border-amber-400 hover:bg-amber-50'"
                                                class="px-2.5 py-2 rounded-xl border text-xs font-mono font-bold transition text-center whitespace-nowrap">
                                                <span x-text="slot.start_time + ' – ' + slot.end_time"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <div x-show="walkInAfternoonSlots.length > 0">
                                    <p class="text-[11px] font-bold uppercase text-indigo-700 mb-1.5">Buổi chiều</p>
                                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                                        <template x-for="slot in walkInAfternoonSlots" :key="slot.schedule_id">
                                            <button type="button"
                                                @click="walkInScheduleId = String(slot.schedule_id)"
                                                :class="String(walkInScheduleId) === String(slot.schedule_id)
                                                    ? 'bg-amber-600 text-white border-amber-600 shadow-sm ring-2 ring-amber-200'
                                                    : 'bg-white text-slate-700 border-slate-200 hover:border-amber-400 hover:bg-amber-50'"
                                                class="px-2.5 py-2 rounded-xl border text-xs font-mono font-bold transition text-center whitespace-nowrap">
                                                <span x-text="slot.start_time + ' – ' + slot.end_time"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div x-show="filteredWalkInSlots.length === 0"
                                class="p-3 rounded-xl bg-white border border-dashed border-slate-300 text-center text-xs text-slate-500">
                                Bác sĩ này không còn khung giờ trống trong ngày đã chọn. Vui lòng đổi bác sĩ hoặc ngày khám khác.
                            </div>

                            <!-- Thanh xác nhận khung giờ đang chọn -->
                            <div x-show="selectedWalkInSlot"
                                class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    <strong>Đã chọn:</strong>
                                    <span class="font-mono font-bold text-amber-800" x-text="selectedWalkInSlot ? (selectedWalkInSlot.start_time + '–' + selectedWalkInSlot.end_time + ' ngày ' + selectedWalkInSlot.work_date_label) : ''"></span>
                                    &bull;
                                    <span class="font-semibold" x-text="selectedWalkInSlot ? (selectedWalkInSlot.doctor_name + ' (' + selectedWalkInSlot.specialty_name + ')') : ''"></span>
                                </span>
                            </div>
                            <p x-show="!selectedWalkInSlot" class="text-[11px] font-semibold text-rose-600">
                                * Vui lòng chạm chọn 1 khung giờ ở lưới phía trên trước khi xác nhận.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="walkin_cccd" class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                    Số CCCD (12 chữ số) *
                                </label>
                                <input id="walkin_cccd" type="text" name="cccd" value="{{ old('cccd') }}" required
                                    maxlength="12" placeholder="VD: 038204009999"
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-amber-500 focus:ring-amber-500">
                            </div>
                            <div>
                                <label for="walkin_name" class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                    Họ và tên bệnh nhân *
                                </label>
                                <input id="walkin_name" type="text" name="name" value="{{ old('name') }}" required
                                    placeholder="VD: Trần Minh Quân"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            </div>
                            <div>
                                <label for="walkin_phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                    Số điện thoại *
                                </label>
                                <input id="walkin_phone" type="text" name="phone" value="{{ old('phone') }}" required
                                    placeholder="VD: 0912345678"
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-amber-500 focus:ring-amber-500">
                            </div>
                            <div>
                                <label for="walkin_dob" class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                    Ngày sinh *
                                </label>
                                <input id="walkin_dob" type="date" name="dob" value="{{ old('dob') }}" required
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            </div>
                        </div>

                        <div>
                            <label for="walkin_email" class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                Email (tùy chọn — bỏ trống nếu khách không có email)
                            </label>
                            <input id="walkin_email" type="email" name="email" value="{{ old('email') }}"
                                placeholder="VD: benhnhan@gmail.com"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>

                        <div>
                            <label for="walkin_symptom" class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                Triệu chứng / Lý do khám sơ bộ
                            </label>
                            <textarea id="walkin_symptom" name="symptom_description" rows="2" maxlength="1000"
                                placeholder="VD: Đau họng, sốt nhẹ từ sáng nay..."
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">{{ old('symptom_description') }}</textarea>
                        </div>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 cursor-pointer">
                            <input type="hidden" name="check_in_now" value="0">
                            <input type="checkbox" name="check_in_now" value="1" @checked(old('walk_in_form') ? (bool) old('check_in_now') : true)
                                class="rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-xs font-semibold text-emerald-900">
                                Tiếp nhận (Check-in) &amp; cấp số thứ tự hàng đợi ngay lập tức tại quầy
                            </span>
                        </label>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" @click="walkInModalOpen = false"
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                                Hủy
                            </button>
                            <button type="submit"
                                :disabled="!walkInScheduleId"
                                :class="walkInScheduleId ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                class="px-5 py-2 text-xs font-bold rounded-xl transition">
                                ✓ Xác nhận tạo lịch vãng lai
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Quét QR bằng Camera / Ảnh chụp phiếu -->
            <div x-show="qrModalOpen" style="display: none;"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4"
                @keydown.escape.window="closeQrModal()">
                <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
                    <div class="px-6 py-4 bg-gradient-to-r from-emerald-800 to-teal-600 text-white flex items-center justify-between">
                        <div>
                            <h3 class="font-display font-bold text-base">Máy Quét Mã QR Tại Quầy Lễ Tân</h3>
                            <p class="text-xs text-emerald-100">Đưa mã QR trên phiếu bệnh nhân vào camera để tự động Check-in</p>
                        </div>
                        <button type="button" @click="closeQrModal()"
                            class="px-2.5 py-1 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold">
                            Đóng ✕
                        </button>
                    </div>

                    <div class="p-5 space-y-4">
                        <div class="relative bg-gray-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center">
                            <video x-ref="qrVideo" playsinline muted class="w-full h-full object-cover"
                                x-show="qrCameraActive"></video>
                            <canvas x-ref="qrCanvas" class="hidden"></canvas>

                            <div x-show="qrCameraActive"
                                class="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <div class="w-44 h-44 border-2 border-emerald-400 rounded-xl shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]"></div>
                            </div>

                            <div x-show="!qrCameraActive" class="text-center p-6 text-gray-300 text-xs space-y-2">
                                <p class="font-semibold text-sm text-white">Camera đang tạm dừng</p>
                                <p>Bấm "Bật lại Camera" để quét tiếp hoặc chọn file ảnh chụp phiếu QR bên dưới.</p>
                            </div>
                        </div>

                        <div x-show="qrStatusMessage"
                            :class="{
                                'bg-emerald-50 border-emerald-200 text-emerald-900': qrStatusType === 'success',
                                'bg-amber-50 border-amber-200 text-amber-900': qrStatusType === 'warning',
                                'bg-rose-50 border-rose-200 text-rose-900': qrStatusType === 'error',
                                'bg-indigo-50 border-indigo-200 text-indigo-900': qrStatusType === 'info',
                            }"
                            class="p-3.5 rounded-xl border text-xs font-semibold space-y-2">
                            <p x-text="qrStatusMessage"></p>
                            <template x-if="qrLastResult">
                                <div class="pt-2 border-t border-current/15 grid grid-cols-2 gap-1.5 text-xs font-normal">
                                    <div>Mã phiếu: <strong class="font-mono" x-text="qrLastResult.appointment_code"></strong></div>
                                    <div>STT hàng đợi: <strong class="font-mono text-sm" x-text="'#' + qrLastResult.queue_number"></strong></div>
                                    <div>Bệnh nhân: <strong x-text="qrLastResult.patient_name"></strong></div>
                                    <div>Bác sĩ: <strong x-text="qrLastResult.doctor_name"></strong></div>
                                </div>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="startCamera()"
                                    class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition">
                                    Bật lại Camera
                                </button>
                                <label
                                    class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg cursor-pointer transition">
                                    Chọn ảnh QR
                                    <input type="file" accept="image/*" class="hidden" @change="decodeImageFile($event)">
                                </label>
                            </div>

                            <button type="button" x-show="qrLastResult" @click="window.location.reload()"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition">
                                Cập nhật danh sách ✓
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thanh tìm kiếm & lọc (UC_R01) -->
            <div class="bg-white p-5 rounded-2xl shadow-theme-xs border border-slate-200/80">
                <form method="GET" action="{{ route('receptionist.checkin.index') }}"
                    class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <input type="hidden" name="tab" :value="activeTab">

                    <div class="md:col-span-4">
                        <label for="search" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Tìm nhanh (Mã phiếu hẹn / CCCD / SĐT / Họ tên)
                        </label>
                        <input type="text" id="search" name="search" value="{{ $search }}"
                            placeholder="VD: SC-2026..., 038204001234, 0912..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="md:col-span-2">
                        <label for="date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Ngày hẹn khám
                        </label>
                        <input type="date" id="date" name="date" value="{{ $selectedDate }}"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="md:col-span-3">
                        <label for="doctor_id"
                            class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Bác sĩ phụ trách
                        </label>
                        <select id="doctor_id" name="doctor_id"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Tất cả bác sĩ --</option>
                            @foreach ($doctors as $doc)
                                <option value="{{ $doc->doctor_id }}" @selected((int) $selectedDoctorId === (int) $doc->doctor_id)>
                                    {{ $doc->degree }} {{ $doc->user?->name }} ({{ $doc->specialty?->specialty_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="status" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Trạng thái
                        </label>
                        <select id="status" name="status"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="all" @selected($selectedStatus === 'all')>Tất cả trạng thái</option>
                            <option value="pending" @selected($selectedStatus === 'pending')>Chờ khám (Pending)</option>
                            <option value="checked_in" @selected($selectedStatus === 'checked_in')>Đã tiếp nhận
                                (Checked-in)</option>
                            <option value="in_progress" @selected($selectedStatus === 'in_progress')>Đang khám (In
                                Progress)</option>
                            <option value="completed" @selected($selectedStatus === 'completed')>Đã hoàn thành (Completed)
                            </option>
                            <option value="cancelled" @selected($selectedStatus === 'cancelled')>Đã hủy / Vắng mặt
                            </option>
                        </select>
                    </div>

                    <div class="md:col-span-1 flex gap-2">
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                            Lọc
                        </button>
                    </div>
                </form>

                <div
                    class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500">
                    <div class="flex items-center gap-2">
                        <span>Mốc thời gian máy chủ hiện tại:</span>
                        <strong class="font-mono text-gray-800">{{ now()->format('d/m/Y H:i') }}</strong>
                        <span>(Múi giờ: Asia/Ho_Chi_Minh)</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('receptionist.checkin.index', ['date' => now()->toDateString()]) }}"
                            class="text-emerald-700 hover:underline font-semibold">Hôm nay</a>
                        <span>&bull;</span>
                        <a href="{{ route('receptionist.checkin.index', ['date' => '']) }}"
                            class="text-teal-700 hover:underline font-semibold">Xem tất cả các ngày</a>
                    </div>
                </div>
            </div>

            <!-- Thanh chuyển Tab -->
            <div class="flex flex-wrap border-b border-slate-200 gap-2">
                <button type="button" @click="activeTab = 'daily'" :class="activeTab === 'daily'
                        ? 'border-emerald-600 text-emerald-700 bg-white'
                        : 'border-transparent text-gray-500 hover:text-gray-700 bg-slate-100/70'"
                    class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-2xl transition flex items-center gap-2">
                    <span>Danh Sách Tiếp Nhận &amp; Điểm Danh</span>
                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-800">
                        {{ $appointments->count() }}
                    </span>
                </button>

                <button type="button" @click="activeTab = 'affected'" :class="activeTab === 'affected'
                        ? 'border-rose-600 text-rose-700 bg-white'
                        : 'border-transparent text-gray-500 hover:text-gray-700 bg-slate-100/70'"
                    class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-2xl transition flex items-center gap-2">
                    <span>Lịch Bị Ảnh Hưởng Do Bác Sĩ Nghỉ Đột Xuất</span>
                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-rose-100 text-rose-800">
                        {{ $affectedAppointments->count() }}
                    </span>
                </button>
            </div>

            <!-- TAB 1: DANH SÁCH LỊCH HẸN TRONG NGÀY -->
            <div x-show="activeTab === 'daily'"
                class="bg-white rounded-2xl shadow-theme-xs border border-slate-200/80 overflow-hidden">
                @if ($appointments->isEmpty())
                    <div class="p-12 text-center space-y-2">
                        <p class="text-gray-600 font-semibold">Không tìm thấy lịch hẹn nào khớp với bộ lọc hiện tại.</p>
                        <p class="text-xs text-gray-400">Bạn có thể đổi ngày hẹn hoặc bấm "Xem tất cả các ngày" để tra cứu
                            rộng hơn.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Mã Phiếu / Giờ Khám</th>
                                    <th class="px-4 py-3 text-left">Bệnh Nhân (CCCD / SĐT)</th>
                                    <th class="px-4 py-3 text-left">Bác Sĩ & Chuyên Khoa</th>
                                    <th class="px-4 py-3 text-center">STT Hàng Đợi</th>
                                    <th class="px-4 py-3 text-center">Trạng Thái</th>
                                    <th class="px-4 py-3 text-right">Thao Tác Lễ Tân</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($appointments as $appointment)
                                    @php
                                        $isNoShowEligible = $appointment->isNoShowEligible();
                                        $noShowUnlockTime = $appointment->start_date_time->copy()->addMinutes(15)->format('H:i');
                                    @endphp
                                    <tr class="hover:bg-gray-50 transition">
                                        <!-- Mã phiếu & Giờ khám -->
                                        <td class="px-4 py-4 align-top">
                                            <div class="font-mono font-bold text-indigo-700 text-sm">
                                                {{ $appointment->appointment_code }}
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1 font-medium">
                                                {{ $appointment->appointment_date?->format('d/m/Y') }}
                                                &bull;
                                                <span class="font-mono font-bold text-gray-900">
                                                    {{ substr((string) $appointment->start_time, 0, 5) }}
                                                </span>
                                            </div>
                                            @if ($appointment->is_affected_by_leave)
                                                <span
                                                    class="inline-block mt-1 px-2 py-0.5 bg-rose-100 text-rose-800 text-[11px] font-bold rounded">
                                                    ⚠ Bác sĩ nghỉ đột xuất
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Thông tin Bệnh nhân -->
                                        <td class="px-4 py-4 align-top">
                                            <div class="font-bold text-gray-900">{{ $appointment->patient?->name }}</div>
                                            <div class="text-xs text-gray-600 mt-0.5">
                                                CCCD: <span
                                                    class="font-mono font-semibold text-gray-800">{{ $appointment->patient?->maskedCccd() ?? 'Chưa cập nhật' }}</span>
                                            </div>
                                            <div class="text-xs text-gray-600">
                                                SĐT: <span
                                                    class="font-mono font-semibold text-gray-800">{{ $appointment->patient?->phone ?? 'Chưa cập nhật' }}</span>
                                            </div>
                                        </td>

                                        <!-- Bác sĩ & Chuyên khoa -->
                                        <td class="px-4 py-4 align-top">
                                            <div class="font-semibold text-gray-900">
                                                {{ $appointment->doctor?->degree }} {{ $appointment->doctor?->user?->name }}
                                            </div>
                                            <div class="text-xs text-emerald-700 font-semibold mt-0.5">
                                                {{ $appointment->doctor?->specialty?->specialty_name }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ $appointment->doctor?->clinic?->clinic_name }}
                                            </div>
                                        </td>

                                        <!-- Số thứ tự hàng đợi -->
                                        <td class="px-4 py-4 align-top text-center">
                                            @if ($appointment->queue_number)
                                                <span
                                                    class="inline-flex items-center justify-center px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 font-mono font-extrabold text-sm">
                                                    #{{ $appointment->queue_number }}
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-400 italic">Chưa cấp</span>
                                            @endif
                                        </td>

                                        <!-- Trạng thái -->
                                        <td class="px-4 py-4 align-top text-center whitespace-nowrap">
                                            @if ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 whitespace-nowrap">
                                                    Chờ khám
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 whitespace-nowrap">
                                                    Đã tiếp nhận
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 whitespace-nowrap">
                                                    Đang khám
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_COMPLETED)
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">
                                                    Đã hoàn thành
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 whitespace-nowrap">
                                                    Đã hủy
                                                </span>
                                                @if ($appointment->cancel_reason)
                                                    <div class="text-[11px] text-rose-600 mt-1 max-w-[180px] mx-auto whitespace-normal">
                                                        Lý do: {{ $appointment->cancel_reason }}
                                                    </div>
                                                @endif
                                            @endif
                                        </td>

                                        <!-- Thao tác Lễ tân -->
                                        <td class="px-4 py-4 align-top text-right">
                                            @if ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                                                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-end gap-2">
                                                    @if (!$appointment->is_affected_by_leave && !$appointment->schedule?->is_day_off)
                                                        <form method="POST"
                                                            action="{{ route('receptionist.appointments.check-in', $appointment) }}"
                                                            onsubmit="return confirm('Xác nhận tiếp nhận (Check-in) cho bệnh nhân {{ $appointment->patient?->name }} ({{ $appointment->appointment_code }})?');">
                                                            @csrf
                                                            <button type="submit"
                                                                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                                                                ✓ Tiếp nhận (Check-in)
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($isNoShowEligible)
                                                        <form method="POST"
                                                            action="{{ route('receptionist.appointments.no-show', $appointment) }}"
                                                            onsubmit="return confirm('Bệnh nhân đã trễ quá 15 phút. Xác nhận đánh dấu Vắng mặt (No-show) cho mã phiếu {{ $appointment->appointment_code }}?');">
                                                            @csrf
                                                            <button type="submit"
                                                                class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg shadow-sm transition">
                                                                ✕ Đánh dấu Vắng mặt
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span
                                                            title="Chỉ được đánh dấu vắng mặt khi quá giờ hẹn 15 phút (từ {{ $noShowUnlockTime }})"
                                                            class="px-2.5 py-1.5 bg-gray-100 text-gray-400 text-xs font-semibold rounded-lg border border-gray-200 cursor-not-allowed">
                                                            Vắng mặt (sau {{ $noShowUnlockTime }})
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400">Đã xử lý</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- TAB 2: DANH SÁCH LỊCH HẸN BỊ ẢNH HƯỞNG DO BÁC SĨ NGHỈ ĐỘT XUẤT -->
            <div x-show="activeTab === 'affected'" style="display: none;"
                class="bg-white rounded-xl shadow-sm border border-rose-200 overflow-hidden">
                <div
                    class="p-4 bg-rose-50 border-b border-rose-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-rose-900">
                            Danh sách lịch hẹn bị ảnh hưởng do Bác sĩ nghỉ đột xuất
                        </h3>
                        <p class="text-xs text-rose-700 mt-0.5">
                            Hệ thống giữ nguyên bản ghi lịch hẹn và gắn cờ cảnh báo để Lễ tân chủ động liên hệ bệnh nhân
                            qua điện thoại hỗ trợ đổi/hủy lịch.
                        </p>
                    </div>
                </div>

                @if ($affectedAppointments->isEmpty())
                    <div class="p-12 text-center space-y-2">
                        <p class="text-gray-600 font-semibold">Hiện không có lịch hẹn nào bị ảnh hưởng bởi ca nghỉ đột xuất.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Mã Phiếu Hẹn</th>
                                    <th class="px-4 py-3 text-left">Bệnh Nhân Cần Liên Hệ</th>
                                    <th class="px-4 py-3 text-left">Số Điện Thoại & CCCD</th>
                                    <th class="px-4 py-3 text-left">Ca Khám Bị Ảnh Hưởng</th>
                                    <th class="px-4 py-3 text-center whitespace-nowrap">Trạng Thái Hỗ Trợ</th>
                                    <th class="px-4 py-3 text-right whitespace-nowrap">Xác Nhận Liên Hệ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($affectedAppointments as $affected)
                                    <tr class="hover:bg-rose-50/40 transition align-top">
                                        <td class="px-4 py-4 font-mono font-bold text-rose-700 whitespace-nowrap">
                                            {{ $affected->appointment_code }}
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="font-bold text-gray-900">{{ $affected->patient?->name }}</div>
                                            <div class="text-xs text-gray-500">Email: {{ $affected->patient?->email }}</div>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <div class="font-mono font-bold text-indigo-700 text-sm">
                                                ☎ {{ $affected->patient?->phone ?? 'Chưa có SĐT' }}
                                            </div>
                                            <div class="text-xs text-gray-600 font-mono">
                                                CCCD: {{ $affected->patient?->maskedCccd('Chưa có CCCD') ?? 'Chưa có CCCD' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="font-semibold text-gray-900">
                                                {{ $affected->doctor?->degree }} {{ $affected->doctor?->user?->name }}
                                                ({{ $affected->doctor?->specialty?->specialty_name }})
                                            </div>
                                            <div class="text-xs text-rose-700 font-semibold mt-0.5">
                                                Ngày {{ $affected->appointment_date?->format('d/m/Y') }} — Giờ
                                                {{ substr((string) $affected->start_time, 0, 5) }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 text-center whitespace-nowrap">
                                            @if ($affected->leave_contacted_at)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">
                                                    ✓ Đã liên hệ
                                                </span>
                                                <div class="text-[11px] text-gray-500 mt-1">
                                                    {{ $affected->leave_contacted_at->format('H:i d/m') }}
                                                    @if ($affected->leaveContactedBy)
                                                        &bull; {{ $affected->leaveContactedBy->name }}
                                                    @endif
                                                </div>
                                                @if ($affected->leave_support_note)
                                                    <div class="text-[11px] text-emerald-800 bg-emerald-50 border border-emerald-100 rounded px-2 py-1 mt-1 max-w-[200px] mx-auto whitespace-normal text-left">
                                                        {{ $affected->leave_support_note }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 whitespace-nowrap">
                                                    Chưa liên hệ ({{ $affected->status }})
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-right">
                                            <form method="POST" action="{{ route('receptionist.appointments.leave-contacted', $affected) }}"
                                                class="flex flex-col items-end gap-1.5 min-w-[210px]">
                                                @csrf
                                                <label for="support-note-{{ $affected->appointment_id }}" class="sr-only">Ghi chú hỗ trợ</label>
                                                <input id="support-note-{{ $affected->appointment_id }}" type="text"
                                                    name="leave_support_note"
                                                    value="{{ $affected->leave_support_note }}"
                                                    maxlength="500"
                                                    placeholder="Ghi chú (VD: Đã gọi, BN sẽ đổi sang chiều)"
                                                    class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                                                <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold border transition whitespace-nowrap {{ $affected->leave_contacted_at ? 'bg-gray-50 hover:bg-gray-100 text-gray-700 border-gray-300' : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600' }}">
                                                    {{ $affected->leave_contacted_at ? 'Cập nhật ghi chú' : '✓ Đánh dấu đã liên hệ' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>