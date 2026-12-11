<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-2xl text-emerald-950 leading-tight flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-11 h-11 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-2xl shadow-sm shadow-emerald-600/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                        </path>
                    </svg>
                </span>
                <span>Lịch Sử &amp; Quản Lý Lịch Hẹn Của Tôi</span>
            </h2>
            <a href="{{ route('patient.booking') }}"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition self-start sm:self-center">
                + Đặt Lịch Khám Mới
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{
        statusFilter: 'all',
        cancelModalOpen: false,
        cancelTarget: null,
        cancelReason: '',

        rescheduleModalOpen: false,
        rescheduleTarget: null,
        rescheduleSlots: [],
        loadingSlots: false,
        slotsError: '',
        selectedNewScheduleId: null,
        selectedRescheduleDate: '',
        selectedRescheduleDoctorId: null,
        fixedTimeSlots: [
            { start: '08:00', end: '08:30' },
            { start: '08:30', end: '09:00' },
            { start: '09:00', end: '09:30' },
            { start: '09:30', end: '10:00' },
            { start: '10:00', end: '10:30' },
            { start: '10:30', end: '11:00' },
            { start: '11:00', end: '11:30' },
            { start: '13:30', end: '14:00' },
            { start: '14:00', end: '14:30' },
            { start: '14:30', end: '15:00' },
            { start: '15:00', end: '15:30' },
            { start: '15:30', end: '16:00' },
            { start: '16:00', end: '16:30' },
            { start: '16:30', end: '17:00' },
        ],

        get availableRescheduleDates() {
            const seen = new Map();
            for (const s of this.rescheduleSlots) {
                if (!seen.has(s.work_date)) {
                    seen.set(s.work_date, { value: s.work_date, label: s.work_date_label });
                }
            }
            return Array.from(seen.values());
        },

        get doctorsForSelectedDate() {
            const seen = new Map();
            for (const s of this.rescheduleSlots) {
                if (s.work_date === this.selectedRescheduleDate && !seen.has(s.doctor_id)) {
                    seen.set(s.doctor_id, {
                        doctor_id: s.doctor_id,
                        name: (s.doctor_degree ? s.doctor_degree + ' ' : '') + s.doctor_name,
                        clinic_name: s.clinic_name,
                    });
                }
            }
            return Array.from(seen.values());
        },

        findSlotForTime(start, end) {
            return this.rescheduleSlots.find(s =>
                s.work_date === this.selectedRescheduleDate &&
                s.doctor_id === this.selectedRescheduleDoctorId &&
                s.start_time === start &&
                s.end_time === end
            ) || null;
        },

        selectRescheduleDate(dateValue) {
            this.selectedRescheduleDate = dateValue;
            this.selectedNewScheduleId = null;
            const docs = this.doctorsForSelectedDate;
            this.selectedRescheduleDoctorId = docs.length > 0 ? docs[0].doctor_id : null;
        },

        openCancelModal(appointment) {
            this.cancelTarget = appointment;
            this.cancelReason = '';
            this.cancelModalOpen = true;
        },

        async openRescheduleModal(appointment) {
            this.rescheduleTarget = appointment;
            this.rescheduleSlots = [];
            this.slotsError = '';
            this.selectedNewScheduleId = null;
            this.selectedRescheduleDate = '';
            this.selectedRescheduleDoctorId = null;
            this.rescheduleModalOpen = true;
            this.loadingSlots = true;

            try {
                const response = await fetch(appointment.reschedule_slots_url, {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || !payload.success) {
                    if (response.status === 429) {
                        this.slotsError = 'Bạn đang thao tác quá nhanh. Vui lòng đợi ít giây rồi thử lại.';
                    } else if (response.status === 403) {
                        this.slotsError = payload?.message || 'Bạn không có quyền xem khung giờ đổi lịch cho phiếu hẹn này.';
                    } else if (response.status === 419 || response.status === 401) {
                        this.slotsError = 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang (F5) và đăng nhập lại.';
                    } else {
                        this.slotsError = payload?.message || 'Không thể tải danh sách khung giờ đổi lịch.';
                    }
                    return;
                }
                this.rescheduleSlots = payload.data || [];
                if (this.availableRescheduleDates.length > 0) {
                    this.selectRescheduleDate(this.availableRescheduleDates[0].value);
                }
            } catch (e) {
                this.slotsError = 'Lỗi kết nối khi tải danh sách khung giờ trống.';
            } finally {
                this.loadingSlots = false;
            }
        }
    }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-4 shadow-sm text-sm font-semibold flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 shadow-sm">
                    <div class="font-bold text-sm mb-1">Không thể thực hiện thao tác:</div>
                    <ul class="list-disc list-inside text-sm space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Quy định hủy / đổi lịch đồng bộ Medilab Emerald -->
            <div class="bg-gradient-to-r from-emerald-50/90 via-white to-teal-50/70 border border-emerald-200/80 rounded-2xl p-4 sm:p-5 text-sm text-emerald-950 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <strong class="font-bold text-emerald-900">Quy định Hủy / Đổi lịch (SC03):</strong>
                        Bạn chỉ có thể hủy hoặc đổi sang khung giờ khác (cùng chuyên khoa) khi lịch hẹn đang ở trạng thái
                        <strong>Chờ khám</strong> và thời điểm hiện tại cách giờ bắt đầu khám ít nhất <strong>2 giờ</strong>.
                        <span class="block mt-1 text-xs text-slate-600">
                            <strong class="text-teal-800">Ngoại lệ nghỉ đột xuất (LH16):</strong> Nếu lịch khám của bạn bị ảnh hưởng do bác sĩ nghỉ đột xuất, bạn được phép chủ động đổi lịch hoặc hủy ngay lập tức (miễn giới hạn 2 giờ).
                        </span>
                    </div>
                </div>
            </div>

            @if ($appointments->isEmpty())
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-12 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <p class="text-slate-600 font-medium">Bạn chưa có lịch hẹn khám bệnh nào.</p>
                    <a href="{{ route('patient.booking') }}"
                        class="inline-flex items-center px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                        Đặt Lịch Khám Ngay &rarr;
                    </a>
                </div>
            @else
                @php
                    $activeCount = $appointments->whereIn('status', \App\Models\Appointment::ACTIVE_STATUSES)->count();
                    $completedCount = $appointments->where('status', \App\Models\Appointment::STATUS_COMPLETED)->count();
                    $cancelledCount = $appointments->where('status', \App\Models\Appointment::STATUS_CANCELLED)->count();
                @endphp
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="statusFilter = 'all'"
                        :class="statusFilter === 'all' ? 'bg-emerald-900 text-white border-emerald-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-300'"
                        class="px-4 py-2 rounded-full text-xs font-bold border transition whitespace-nowrap">
                        Tất cả ({{ $appointments->count() }})
                    </button>
                    <button type="button" @click="statusFilter = 'active'"
                        :class="statusFilter === 'active' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-amber-800 border-amber-200 hover:bg-amber-50'"
                        class="px-4 py-2 rounded-full text-xs font-bold border transition whitespace-nowrap">
                        Đang hoạt động ({{ $activeCount }})
                    </button>
                    <button type="button" @click="statusFilter = 'completed'"
                        :class="statusFilter === 'completed' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-emerald-800 border-emerald-200 hover:bg-emerald-50'"
                        class="px-4 py-2 rounded-full text-xs font-bold border transition whitespace-nowrap">
                        Hoàn thành ({{ $completedCount }})
                    </button>
                    <button type="button" @click="statusFilter = 'cancelled'"
                        :class="statusFilter === 'cancelled' ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-white text-rose-800 border-rose-200 hover:bg-rose-50'"
                        class="px-4 py-2 rounded-full text-xs font-bold border transition whitespace-nowrap">
                        Đã hủy ({{ $cancelledCount }})
                    </button>
                </div>

                <div class="space-y-4">
                    @foreach ($appointments as $appointment)
                        @php
                            $filterGroup = in_array($appointment->status, \App\Models\Appointment::ACTIVE_STATUSES, true)
                                ? 'active'
                                : $appointment->status;
                            $statusMeta = match ($appointment->status) {
                                \App\Models\Appointment::STATUS_PENDING => ['label' => 'Chờ khám', 'classes' => 'bg-amber-100 text-amber-800 border-amber-200'],
                                \App\Models\Appointment::STATUS_CHECKED_IN => ['label' => 'Đã tiếp nhận', 'classes' => 'bg-sky-100 text-sky-800 border-sky-200'],
                                \App\Models\Appointment::STATUS_IN_PROGRESS => ['label' => 'Đang khám', 'classes' => 'bg-indigo-100 text-indigo-800 border-indigo-200'],
                                \App\Models\Appointment::STATUS_COMPLETED => ['label' => 'Hoàn thành', 'classes' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
                                \App\Models\Appointment::STATUS_CANCELLED => ['label' => 'Đã hủy', 'classes' => 'bg-rose-100 text-rose-800 border-rose-200'],
                                default => ['label' => $appointment->status, 'classes' => 'bg-slate-100 text-slate-800 border-slate-200'],
                            };
                            $canModify = $appointment->canBeCancelledOrRescheduled();
                            $appointmentPayload = [
                                'appointment_id' => $appointment->appointment_id,
                                'appointment_code' => $appointment->appointment_code,
                                'specialty_name' => $appointment->doctor?->specialty?->specialty_name,
                                'doctor_name' => $appointment->doctor?->user?->name,
                                'date_time' => substr((string) $appointment->start_time, 0, 5) . ' - ' . $appointment->appointment_date?->format('d/m/Y'),
                                'cancel_url' => route('patient.appointments.cancel', $appointment),
                                'reschedule_url' => route('patient.appointments.reschedule', $appointment),
                                'reschedule_slots_url' => route('patient.appointments.reschedule-slots', $appointment),
                            ];
                        @endphp

                        <div x-show="statusFilter === 'all' || statusFilter === '{{ $filterGroup }}'"
                            class="bg-white rounded-2xl shadow-sm border border-slate-200/80 hover:border-emerald-300 p-5 sm:p-6 transition">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="font-mono font-extrabold text-base text-emerald-950 bg-slate-100 px-2.5 py-0.5 rounded-lg">
                                            {{ $appointment->appointment_code }}
                                        </span>
                                        <span class="inline-flex items-center px-3 py-0.5 text-xs font-bold rounded-full border whitespace-nowrap {{ $statusMeta['classes'] }}">
                                            {{ $statusMeta['label'] }}
                                        </span>
                                        @if ($appointment->rescheduled_at)
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold rounded-full bg-teal-50 text-teal-700 border border-teal-200 whitespace-nowrap">
                                                Đã đổi lịch lúc {{ $appointment->rescheduled_at->format('H:i d/m/Y') }}
                                            </span>
                                        @endif
                                        @if ($appointment->is_affected_by_leave)
                                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-rose-100 text-rose-800 border border-rose-200 whitespace-nowrap">
                                                ⚠ Bác sĩ nghỉ đột xuất — Được đổi/hủy ngay (miễn mốc 2 giờ)
                                            </span>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-1.5 text-sm text-slate-600">
                                        <div>
                                            Chuyên khoa: <strong class="text-slate-900">{{ $appointment->doctor?->specialty?->specialty_name }}</strong>
                                        </div>
                                        <div>
                                            Bác sĩ: <strong class="text-slate-900">{{ $appointment->doctor?->degree }} {{ $appointment->doctor?->user?->name }}</strong>
                                        </div>
                                        <div>
                                            Thời gian: <strong class="text-emerald-700 font-mono">{{ substr((string) $appointment->start_time, 0, 5) }} | {{ $appointment->appointment_date?->format('d/m/Y') }}</strong>
                                        </div>
                                        <div>
                                            Cơ sở: <strong class="text-slate-900">{{ $appointment->doctor?->clinic?->clinic_name }}</strong>
                                        </div>
                                    </div>

                                    @if ($appointment->symptom_description)
                                        <p class="text-xs text-slate-500">
                                            Triệu chứng: <span class="text-slate-700">{{ $appointment->symptom_description }}</span>
                                        </p>
                                    @endif

                                    @if ($appointment->examination_note)
                                        <div class="mt-2 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950">
                                            <div class="font-bold text-emerald-800 mb-0.5">Kết quả khám &amp; Dặn dò của Bác sĩ:</div>
                                            <div class="whitespace-pre-line">{{ $appointment->examination_note }}</div>
                                        </div>
                                    @endif

                                    @if ($appointment->cancel_reason)
                                        <p class="text-xs text-rose-600 font-semibold">
                                            Lý do hủy: {{ $appointment->cancel_reason }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="{{ route('patient.booking.receipt', $appointment) }}"
                                        class="px-4 py-2 rounded-xl border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-600 hover:text-white hover:border-emerald-600 text-emerald-800 text-xs font-bold transition">
                                        Xem Phiếu Hẹn QR
                                    </a>

                                    @if ($canModify)
                                        <button type="button"
                                            @click='openRescheduleModal(@json($appointmentPayload))'
                                            class="px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition">
                                            Đổi Lịch
                                        </button>
                                        <button type="button"
                                            @click='openCancelModal(@json($appointmentPayload))'
                                            class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition">
                                            Hủy Lịch
                                        </button>
                                    @elseif ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                                        <span class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-medium"
                                            title="Đã qua mốc 2 giờ trước giờ khám nên không thể hủy hoặc đổi trực tuyến">
                                            Khóa hủy/đổi (&lt; 2 giờ)
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Modal Hủy Lịch -->
        <div x-show="cancelModalOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div @click.away="cancelModalOpen = false"
                class="bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-display text-lg font-bold text-slate-900">Xác Nhận Hủy Lịch Hẹn</h3>
                    <button type="button" @click="cancelModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
                </div>

                <template x-if="cancelTarget">
                    <form method="POST" :action="cancelTarget.cancel_url" class="space-y-4">
                        @csrf
                        <div class="p-3.5 bg-slate-50 border border-slate-200/70 rounded-2xl text-sm text-slate-700 space-y-1">
                            <div>Mã phiếu: <strong class="font-mono text-slate-900" x-text="cancelTarget.appointment_code"></strong></div>
                            <div>Bác sĩ: <strong class="text-slate-900" x-text="cancelTarget.doctor_name"></strong></div>
                            <div>Thời gian: <strong class="text-emerald-700" x-text="cancelTarget.date_time"></strong></div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Lý do hủy lịch <span class="text-rose-500">*</span></label>
                            <textarea name="cancel_reason" x-model="cancelReason" rows="3" required minlength="3"
                                placeholder="Ví dụ: Bận việc đột xuất, muốn đặt lại ngày khác..."
                                class="w-full rounded-xl border-slate-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="cancelModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                                Đóng
                            </button>
                            <button type="submit"
                                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold shadow-sm">
                                Xác Nhận Hủy Lịch
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        <!-- Modal Đổi Lịch -->
        <div x-show="rescheduleModalOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div @click.away="rescheduleModalOpen = false"
                class="bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-display text-lg font-bold text-slate-900">Đổi Sang Khung Giờ Mới</h3>
                        <p class="text-xs text-slate-500 mt-0.5" x-show="rescheduleTarget">
                            Chỉ hiển thị khung giờ còn trống cùng chuyên khoa: <strong class="text-emerald-700" x-text="rescheduleTarget?.specialty_name"></strong>
                        </p>
                    </div>
                    <button type="button" @click="rescheduleModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
                </div>

                <template x-if="loadingSlots">
                    <div class="py-8 text-center text-sm font-medium text-emerald-700">Đang tải danh sách khung giờ khả dụng...</div>
                </template>

                <template x-if="slotsError && !loadingSlots">
                    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl" x-text="slotsError"></div>
                </template>

                <template x-if="!loadingSlots && !slotsError && rescheduleSlots.length === 0">
                    <div class="p-6 bg-slate-50 border border-slate-200 text-slate-600 text-sm rounded-2xl text-center">
                        Hiện chưa có khung giờ trống khác cùng chuyên khoa trong 7 ngày tới.
                    </div>
                </template>

                <template x-if="!loadingSlots && rescheduleSlots.length > 0 && rescheduleTarget">
                    <form method="POST" :action="rescheduleTarget.reschedule_url" class="space-y-4">
                        @csrf
                        <input type="hidden" name="new_schedule_id" :value="selectedNewScheduleId">

                        <div class="space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                                    1. Chọn ngày khám
                                </label>
                                <input type="date"
                                    x-model="selectedRescheduleDate"
                                    @change="selectRescheduleDate($event.target.value)"
                                    :min="availableRescheduleDates[0]?.value"
                                    :max="availableRescheduleDates[availableRescheduleDates.length - 1]?.value"
                                    class="rounded-xl border-slate-300 text-xs font-medium shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="d in availableRescheduleDates" :key="d.value">
                                    <button type="button"
                                        @click="selectRescheduleDate(d.value)"
                                        :class="selectedRescheduleDate === d.value
                                            ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm'
                                            : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-400'"
                                        class="px-3.5 py-1.5 rounded-xl border text-xs font-semibold transition"
                                        x-text="d.label">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <template x-if="doctorsForSelectedDate.length > 0">
                            <div class="space-y-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                                    2. Bác sĩ phụ trách
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="doc in doctorsForSelectedDate" :key="doc.doctor_id">
                                        <button type="button"
                                            @click="selectedRescheduleDoctorId = doc.doctor_id; selectedNewScheduleId = null"
                                            :class="selectedRescheduleDoctorId === doc.doctor_id
                                                ? 'bg-emerald-50 text-emerald-800 border-emerald-500 ring-1 ring-emerald-500'
                                                : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-300'"
                                            class="px-3.5 py-1.5 rounded-xl border text-xs font-semibold transition">
                                            <span x-text="doc.name"></span>
                                            <span class="text-slate-400 font-normal" x-text="'(' + doc.clinic_name + ')'"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="doctorsForSelectedDate.length === 0">
                            <div class="p-4 bg-slate-50 border border-slate-200 text-slate-600 text-xs rounded-xl text-center">
                                Không có khung giờ trống trong ngày này. Vui lòng chọn ngày khác.
                            </div>
                        </template>

                        <template x-if="doctorsForSelectedDate.length > 0">
                            <div class="space-y-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                                    3. Chọn khung giờ cố định
                                </label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    <template x-for="ft in fixedTimeSlots" :key="ft.start">
                                        <button type="button"
                                            x-data="{ get slot() { return findSlotForTime(ft.start, ft.end); } }"
                                            :disabled="!slot"
                                            @click="slot && (selectedNewScheduleId = slot.schedule_id)"
                                            :class="{
                                                'border-emerald-600 bg-emerald-50 ring-2 ring-emerald-500 text-emerald-950': slot && selectedNewScheduleId === slot.schedule_id,
                                                'border-slate-200 bg-white hover:border-emerald-400 text-slate-800': slot && selectedNewScheduleId !== slot.schedule_id,
                                                'border-slate-100 bg-slate-100 text-slate-400 cursor-not-allowed opacity-70': !slot
                                            }"
                                            class="p-2.5 rounded-xl border text-center transition">
                                            <div class="font-mono font-bold text-xs" x-text="ft.start + ' - ' + ft.end"></div>
                                            <div class="text-[11px] mt-0.5"
                                                :class="slot ? 'text-emerald-700 font-semibold' : 'text-slate-400'"
                                                x-text="slot ? 'Còn trống' : 'Không trống'">
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="rescheduleModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                                Đóng
                            </button>
                            <button type="submit" :disabled="!selectedNewScheduleId"
                                :class="selectedNewScheduleId ? 'bg-emerald-600 hover:bg-emerald-700 shadow-sm' : 'bg-slate-300 cursor-not-allowed'"
                                class="px-5 py-2 rounded-xl text-white text-sm font-bold transition">
                                Xác Nhận Đổi Lịch
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-app-layout>
