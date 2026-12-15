<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-10 h-10 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                        </path>
                    </svg>
                </span>
                Hàng Đợi Khám Bệnh — {{ $doctor->degree }} {{ $doctor->user?->name }}
            </h2>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-full">
                    {{ $doctor->specialty?->specialty_name }} &bull; {{ $doctor->clinic?->clinic_name }}
                </span>
                <a href="{{ route('doctor.dashboard') }}"
                    class="px-4 py-2 bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 text-sm font-semibold rounded-xl transition">
                    &larr; Không Gian Bác Sĩ
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="{
        symptomModalOpen: false,
        selectedAppointment: null,
        completeModalOpen: false,
        completeTarget: null,
        examinationNote: '',
        transferSpecialties: @js($transferSpecialties ?? []),
        showTransferForm: false,
        transferSpecialtyId: '',
        transferDoctorId: '',
        transferReason: '',
        get transferDoctors() {
            const found = this.transferSpecialties.find(s => String(s.specialty_id) === String(this.transferSpecialtyId));
            return found ? found.doctors : [];
        },
        openSymptomModal(data, openTransfer = false) {
            this.selectedAppointment = data;
            this.symptomModalOpen = true;
            this.showTransferForm = Boolean(openTransfer && data.can_transfer);
            this.transferDoctorId = '';
            this.transferReason = '';
            const suggested = data.ai_specialty
                ? this.transferSpecialties.find(s => s.specialty_name === data.ai_specialty)
                : null;
            this.transferSpecialtyId = suggested ? String(suggested.specialty_id) : '';
        },
        openCompleteModal(data) {
            this.symptomModalOpen = false;
            this.completeTarget = data;
            this.examinationNote = '';
            this.completeModalOpen = true;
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

            <!-- Thống kê nhanh hàng đợi của Bác sĩ -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-slate-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Tổng lịch phân công</p>
                    <p class="font-display text-2xl font-extrabold text-gray-900 mt-1">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-sky-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-600">Sẵn sàng khám (Check-in)</p>
                    <p class="font-display text-2xl font-extrabold text-sky-700 mt-1">{{ $summary['checked_in'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-teal-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-teal-600">Đang khám</p>
                    <p class="font-display text-2xl font-extrabold text-teal-700 mt-1">{{ $summary['in_progress'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-emerald-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Đã hoàn thành</p>
                    <p class="font-display text-2xl font-extrabold text-emerald-700 mt-1">{{ $summary['completed'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-theme-xs border border-amber-200/80">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Chờ Lễ tân Check-in</p>
                    <p class="font-display text-2xl font-extrabold text-amber-700 mt-1">{{ $summary['pending'] }}</p>
                </div>
            </div>

            <!-- Tabs lọc nhanh trạng thái hàng đợi -->
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $statusTabs = [
                        'all' => ['label' => 'Tất cả', 'count' => $summary['total']],
                        'checked_in' => ['label' => 'Chờ khám', 'count' => $summary['checked_in']],
                        'in_progress' => ['label' => 'Đang khám', 'count' => $summary['in_progress']],
                        'completed' => ['label' => 'Đã hoàn thành', 'count' => $summary['completed']],
                        'pending' => ['label' => 'Chờ tiếp đón', 'count' => $summary['pending']],
                    ];
                @endphp
                @foreach ($statusTabs as $tabKey => $tabInfo)
                    <a href="{{ route('doctor.queue.index', ['date' => $selectedDate, 'status' => $tabKey, 'search' => $search]) }}"
                        @class([
                            'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border transition whitespace-nowrap',
                            'bg-emerald-600 text-white border-emerald-600 shadow-xs' => $selectedStatus === $tabKey,
                            'bg-white text-slate-600 border-slate-200 hover:border-emerald-300 hover:text-emerald-700' => $selectedStatus !== $tabKey,
                        ])>
                        <span>{{ $tabInfo['label'] }}</span>
                        <span @class([
                            'px-1.5 py-0.5 rounded-full text-[11px] font-bold',
                            'bg-white/20 text-white' => $selectedStatus === $tabKey,
                            'bg-slate-100 text-slate-600' => $selectedStatus !== $tabKey,
                        ])>{{ $tabInfo['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <!-- Thanh bộ lọc -->
            <div class="bg-white p-5 rounded-2xl shadow-theme-xs border border-slate-200/80">
                <form method="GET" action="{{ route('doctor.queue.index') }}"
                    class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <div class="md:col-span-5">
                        <label for="search" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Tìm nhanh (Mã phiếu / Họ tên / CCCD / SĐT)
                        </label>
                        <input type="text" id="search" name="search" value="{{ $search }}"
                            placeholder="VD: SC-2026..., Nguyễn Văn..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="md:col-span-3">
                        <label for="date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Ngày khám
                        </label>
                        <input type="date" id="date" name="date" value="{{ $selectedDate }}"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="md:col-span-3">
                        <label for="status" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            Trạng thái tiến trình
                        </label>
                        <select id="status" name="status"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="all" @selected($selectedStatus === 'all')>Tất cả trạng thái</option>
                            <option value="checked_in" @selected($selectedStatus === 'checked_in')>Đã tiếp nhận</option>
                            <option value="in_progress" @selected($selectedStatus === 'in_progress')>Đang khám</option>
                            <option value="completed" @selected($selectedStatus === 'completed')>Đã hoàn thành</option>
                            <option value="pending" @selected($selectedStatus === 'pending')>Chờ tiếp đón</option>
                            <option value="cancelled" @selected($selectedStatus === 'cancelled')>Đã hủy</option>
                        </select>
                    </div>

                    <div class="md:col-span-1">
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                            Lọc
                        </button>
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500">
                    <span>Quy trình khám: <strong>Đã tiếp nhận &rarr; Đang khám &rarr; Hoàn thành</strong>.</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('doctor.queue.index', ['date' => now()->toDateString()]) }}"
                            class="text-emerald-700 hover:underline font-semibold">Hôm nay</a>
                        <span>&bull;</span>
                        <a href="{{ route('doctor.queue.index', ['date' => '']) }}"
                            class="text-teal-700 hover:underline font-semibold">Xem tất cả các ngày</a>
                    </div>
                </div>
            </div>

            <!-- Danh sách hàng đợi khám của Bác sĩ -->
            <div class="bg-white rounded-2xl shadow-theme-xs border border-slate-200/80 overflow-hidden">
                @if ($appointments->isEmpty())
                    <div class="p-12 text-center space-y-2">
                        <p class="text-gray-600 font-semibold">Không có bệnh nhân nào trong hàng đợi khám khớp với bộ lọc hiện tại.</p>
                        <p class="text-xs text-gray-400">Hãy chọn ngày khác hoặc bấm "Xem tất cả các ngày" để xem toàn bộ lịch được phân công cho bạn.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-center">STT</th>
                                    <th class="px-4 py-3 text-left">Mã Phiếu / Giờ Hẹn</th>
                                    <th class="px-4 py-3 text-left">Thông Tin Bệnh Nhân</th>
                                    <th class="px-4 py-3 text-left">Triệu Chứng & Gợi Ý AI</th>
                                    <th class="px-4 py-3 text-center">Trạng Thái</th>
                                    <th class="px-4 py-3 text-right">Cập Nhật Tiến Trình</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($appointments as $appointment)
                                    @php
                                        $aiData = $appointment->ai_extracted_data
                                            ? json_decode($appointment->ai_extracted_data, true)
                                            : null;
                                        $rawAiSymptoms = $aiData['extracted_symptoms']
                                            ?? ($aiData['matched_symptoms'] ?? null);
                                        $aiSymptoms = is_array($rawAiSymptoms)
                                            ? $rawAiSymptoms
                                            : [];
                                        $aiSpecialty = $aiData['recommended_specialty']['specialty_name'] ?? ($aiData['recommended_specialty'] ?? null);
                                        $aiReason = $aiData['recommended_specialty']['confidence_reason'] ?? null;
                                        $pastHistory = collect($patientHistoryMap[$appointment->patient_id] ?? [])
                                            ->reject(fn ($h) => (int) $h['appointment_id'] === (int) $appointment->appointment_id)
                                            ->values()
                                            ->all();
                                        $modalPayload = [
                                            'appointment_code' => $appointment->appointment_code,
                                            'status' => $appointment->status,
                                            'can_transfer' => in_array($appointment->status, [\App\Models\Appointment::STATUS_CHECKED_IN, \App\Models\Appointment::STATUS_IN_PROGRESS], true),
                                            'start_url' => route('doctor.appointments.start', $appointment),
                                            'complete_url' => route('doctor.appointments.complete', $appointment),
                                            'transfer_url' => route('doctor.appointments.transfer', $appointment),
                                            'patient_name' => $appointment->patient?->name,
                                            'patient_dob' => $appointment->patient?->dob?->format('d/m/Y') ?? 'Chưa cập nhật',
                                            'patient_phone' => $appointment->patient?->phone ?? 'Chưa cập nhật',
                                            'patient_cccd' => $appointment->patient?->maskedCccd() ?? 'Chưa cập nhật',
                                            'appointment_time' => ($appointment->appointment_date?->format('d/m/Y') ?? '') . ' — ' . substr((string) $appointment->start_time, 0, 5),
                                            'symptom_description' => $appointment->symptom_description ?: 'Bệnh nhân không khai báo mô tả triệu chứng trước khi đặt lịch.',
                                            'ai_symptoms' => $aiSymptoms,
                                            'ai_specialty' => is_string($aiSpecialty) ? $aiSpecialty : null,
                                            'ai_reason' => is_string($aiReason) ? $aiReason : null,
                                            'ai_source' => $aiData['analysis_mode'] ?? ($aiData['source'] ?? null),
                                            'examination_note' => $appointment->examination_note,
                                            'transferred_from_doctor' => $appointment->transferredFromDoctor?->user?->name,
                                            'transferred_from_specialty' => $appointment->transferredFromDoctor?->specialty?->specialty_name,
                                            'transferred_at' => $appointment->transferred_at?->format('H:i d/m/Y'),
                                            'transfer_reason' => $appointment->transfer_reason,
                                            'past_history' => $pastHistory,
                                        ];
                                        $completePayload = [
                                            'appointment_code' => $appointment->appointment_code,
                                            'patient_name' => $appointment->patient?->name,
                                            'complete_url' => route('doctor.appointments.complete', $appointment),
                                        ];
                                    @endphp
                                    <tr class="hover:bg-blue-50/30 transition">
                                        <!-- STT -->
                                        <td class="px-4 py-4 align-top text-center">
                                            @if ($appointment->queue_number)
                                                <span
                                                    class="inline-flex items-center justify-center px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 font-mono font-extrabold text-sm">
                                                    #{{ $appointment->queue_number }}
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-400 italic">—</span>
                                            @endif
                                        </td>

                                        <!-- Mã phiếu & giờ -->
                                        <td class="px-4 py-4 align-top">
                                            <button type="button"
                                                @click="openSymptomModal(@js($modalPayload))"
                                                class="font-mono font-bold text-blue-700 hover:text-emerald-700 hover:underline text-left">
                                                {{ $appointment->appointment_code }}
                                            </button>
                                            <div class="text-xs text-gray-600 mt-1">
                                                {{ $appointment->appointment_date?->format('d/m/Y') }}
                                                &bull;
                                                <span class="font-mono font-bold text-gray-900">
                                                    {{ substr((string) $appointment->start_time, 0, 5) }}
                                                </span>
                                            </div>
                                        </td>

                                        <!-- Bệnh nhân -->
                                        <td class="px-4 py-4 align-top">
                                            <button type="button"
                                                @click="openSymptomModal(@js($modalPayload))"
                                                class="font-bold text-gray-900 hover:text-emerald-700 hover:underline text-left">
                                                {{ $appointment->patient?->name }}
                                            </button>
                                            <div class="text-xs text-gray-600 mt-0.5">
                                                Ngày sinh: {{ $appointment->patient?->dob?->format('d/m/Y') ?? '—' }}
                                            </div>
                                            <div class="text-xs text-gray-500 font-mono">
                                                SĐT: {{ $appointment->patient?->phone ?? '—' }}
                                            </div>
                                            @if ($appointment->transferred_from_doctor_id)
                                                <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                    Chuyển từ {{ $appointment->transferredFromDoctor?->specialty?->specialty_name ?? 'khoa khác' }}
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Triệu chứng & AI -->
                                        <td class="px-4 py-4 align-top max-w-xs">
                                            @if ($appointment->symptom_description)
                                                <p class="text-xs text-gray-800 line-clamp-2">
                                                    {{ $appointment->symptom_description }}
                                                </p>
                                            @else
                                                <p class="text-xs text-gray-400 italic">Chưa có mô tả triệu chứng</p>
                                            @endif

                                            @if (! empty($aiSymptoms))
                                                <div class="flex flex-wrap gap-1 mt-1.5">
                                                    @foreach (array_slice($aiSymptoms, 0, 3) as $sym)
                                                        <span class="px-2 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded">
                                                            {{ is_array($sym) ? ($sym['symptom_name'] ?? $sym['name'] ?? '') : $sym }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <button type="button"
                                                @click="openSymptomModal(@js($modalPayload))"
                                                class="mt-2 inline-flex items-center text-xs font-bold text-emerald-700 hover:underline">
                                                Xem chi tiết &amp; xử lý &rarr;
                                            </button>
                                        </td>

                                        <!-- Trạng thái -->
                                        <td class="px-4 py-4 align-top text-center whitespace-nowrap">
                                            @if ($appointment->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 whitespace-nowrap">
                                                    Đã tiếp nhận
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 whitespace-nowrap">
                                                    Đang khám
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_COMPLETED)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">
                                                    Đã hoàn thành
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 whitespace-nowrap">
                                                    Chờ Check-in
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 whitespace-nowrap">
                                                    Đã hủy
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Thao tác tiến trình khám -->
                                        <td class="px-4 py-4 align-top text-right">
                                            @if ($appointment->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                                                <div class="inline-flex flex-col items-end gap-1.5">
                                                    <form method="POST"
                                                        action="{{ route('doctor.appointments.start', $appointment) }}"
                                                        onsubmit="return confirm('Bắt đầu khám cho bệnh nhân {{ $appointment->patient?->name }} ({{ $appointment->appointment_code }})?');">
                                                        @csrf
                                                        <button type="submit"
                                                            class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                                                            ▶ Bắt đầu khám
                                                        </button>
                                                    </form>
                                                    @if (! empty($transferSpecialties))
                                                        <button type="button"
                                                            @click="openSymptomModal(@js($modalPayload), true)"
                                                            class="px-3 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold rounded-lg transition whitespace-nowrap">
                                                            ⇄ Chuyển khoa
                                                        </button>
                                                    @endif
                                                </div>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
                                                <div class="inline-flex flex-col items-end gap-1.5">
                                                    <button type="button"
                                                        @click="openCompleteModal(@js($completePayload))"
                                                        class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition whitespace-nowrap">
                                                        ✓ Hoàn tất & Ghi kết quả
                                                    </button>
                                                    @if (! empty($transferSpecialties))
                                                        <button type="button"
                                                            @click="openSymptomModal(@js($modalPayload), true)"
                                                            class="px-3 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold rounded-lg transition whitespace-nowrap">
                                                            ⇄ Chuyển khoa
                                                        </button>
                                                    @endif
                                                </div>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_PENDING)
                                                <span
                                                    title="Bệnh nhân cần được tiếp nhận tại quầy lễ tân trước khi bắt đầu khám."
                                                    class="inline-block px-2.5 py-1.5 bg-gray-100 text-gray-400 text-xs font-semibold rounded-lg border border-gray-200 cursor-not-allowed whitespace-nowrap">
                                                    Chờ tiếp đón
                                                </span>
                                            @elseif ($appointment->status === \App\Models\Appointment::STATUS_COMPLETED)
                                                <div class="text-right space-y-1">
                                                    <span class="text-xs font-semibold text-emerald-700">✓ Đã hoàn tất</span>
                                                    @if ($appointment->examination_note)
                                                        <p class="text-[11px] text-gray-500 max-w-[180px] ml-auto line-clamp-2" title="{{ $appointment->examination_note }}">
                                                            {{ $appointment->examination_note }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- Modal Chi tiết & Xử lý Lượt Khám (bao gồm Chuyển chuyên khoa) -->
        <div x-show="symptomModalOpen" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @keydown.escape.window="symptomModalOpen = false">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden"
                @click.away="symptomModalOpen = false">
                <div class="bg-gradient-to-r from-emerald-800 to-teal-600 px-6 py-4 text-white flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-emerald-100 font-semibold">Chi Tiết &amp; Xử Lý Lượt Khám</p>
                        <h3 class="text-lg font-bold font-mono" x-text="selectedAppointment?.appointment_code"></h3>
                    </div>
                    <button type="button" @click="symptomModalOpen = false"
                        class="text-emerald-100 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-4 text-sm overflow-y-auto flex-1">
                    <template x-if="selectedAppointment?.transfer_reason">
                        <div class="p-3.5 bg-amber-50 border border-amber-300 rounded-xl text-amber-950 space-y-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-800">
                                Thông tin chuyển chuyên khoa
                                <span class="font-normal normal-case" x-show="selectedAppointment?.transferred_at" x-text="'(' + selectedAppointment.transferred_at + ')'"></span>
                            </p>
                            <p class="text-xs text-amber-900">
                                Chuyển từ <strong x-text="selectedAppointment?.transferred_from_specialty || 'chuyên khoa khác'"></strong>
                                <template x-if="selectedAppointment?.transferred_from_doctor">
                                    <span> (<span x-text="selectedAppointment.transferred_from_doctor"></span>)</span>
                                </template>
                            </p>
                            <p class="text-xs text-amber-950"><span class="font-semibold">Lý do:</span> <span x-text="selectedAppointment.transfer_reason"></span></p>
                        </div>
                    </template>
                    <div class="grid grid-cols-2 gap-3 bg-gray-50 p-4 rounded-xl border border-gray-100">
                        <div>
                            <p class="text-xs text-gray-500">Bệnh nhân</p>
                            <p class="font-bold text-gray-900" x-text="selectedAppointment?.patient_name"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Ngày / Giờ hẹn</p>
                            <p class="font-mono font-bold text-blue-700" x-text="selectedAppointment?.appointment_time"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Ngày sinh / SĐT</p>
                            <p class="text-gray-800" x-text="(selectedAppointment?.patient_dob || '') + ' • ' + (selectedAppointment?.patient_phone || '')"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Số CCCD</p>
                            <p class="font-mono text-gray-800" x-text="selectedAppointment?.patient_cccd"></p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Mô tả triệu chứng của bệnh nhân</p>
                        <div class="p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl text-gray-800"
                            x-text="selectedAppointment?.symptom_description"></div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Kết quả trích xuất AI</p>
                        <template x-if="(selectedAppointment?.ai_symptoms && selectedAppointment.ai_symptoms.length > 0) || selectedAppointment?.ai_specialty">
                            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl space-y-2">
                                <template x-if="selectedAppointment?.ai_symptoms && selectedAppointment.ai_symptoms.length > 0">
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="(sym, idx) in selectedAppointment.ai_symptoms" :key="idx">
                                            <span class="px-2.5 py-1 text-xs font-semibold bg-white text-emerald-800 border border-emerald-200 rounded-lg"
                                                x-text="typeof sym === 'object' ? (sym.symptom_name || sym.name || '') : sym"></span>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="selectedAppointment?.ai_specialty">
                                    <p class="text-xs text-emerald-900">
                                        Chuyên khoa gợi ý: <strong x-text="selectedAppointment.ai_specialty"></strong>
                                    </p>
                                </template>
                                <template x-if="selectedAppointment?.ai_reason">
                                    <p class="text-xs text-emerald-800/90" x-text="selectedAppointment.ai_reason"></p>
                                </template>
                            </div>
                        </template>
                        <template x-if="(!selectedAppointment?.ai_symptoms || selectedAppointment.ai_symptoms.length === 0) && !selectedAppointment?.ai_specialty">
                            <p class="text-xs text-gray-400 italic">Không có dữ liệu trích xuất AI cho phiếu hẹn này.</p>
                        </template>
                    </div>

                    <template x-if="selectedAppointment?.examination_note">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 mb-1">Kết quả khám & Dặn dò đã ghi nhận</p>
                            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-950 whitespace-pre-line"
                                x-text="selectedAppointment.examination_note"></div>
                        </div>
                    </template>

                    <div class="space-y-2 pt-2 border-t border-gray-100">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Lịch sử các lần khám trước tại phòng khám</p>
                        <template x-if="selectedAppointment?.past_history && selectedAppointment.past_history.length > 0">
                            <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                                <template x-for="item in selectedAppointment.past_history" :key="item.appointment_id">
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono font-bold text-indigo-700" x-text="item.appointment_code"></span>
                                            <span class="text-gray-500" x-text="item.date_label"></span>
                                        </div>
                                        <div class="text-gray-700 font-semibold" x-text="item.specialty_name + ' — ' + item.doctor_name"></div>
                                        <template x-if="item.symptom_description">
                                            <div class="text-gray-600"><span class="font-semibold">Triệu chứng:</span> <span x-text="item.symptom_description"></span></div>
                                        </template>
                                        <template x-if="item.examination_note">
                                            <div class="text-emerald-800 bg-emerald-50/80 px-2 py-1 rounded border border-emerald-100">
                                                <span class="font-semibold">Kết quả / Dặn dò:</span> <span x-text="item.examination_note"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="!selectedAppointment?.past_history || selectedAppointment.past_history.length === 0">
                            <p class="text-xs text-gray-400 italic">Bệnh nhân chưa có lịch sử lượt khám hoàn tất nào trước đây.</p>
                        </template>
                    </div>

                    <!-- Khu vực Xử lý trực tiếp & Phân tuyến chuyển khoa -->
                    <template x-if="selectedAppointment?.can_transfer">
                        <div class="space-y-3 pt-3 border-t border-gray-200">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-gray-600">Xử lý lượt khám &amp; Phân tuyến chuyên khoa</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <template x-if="selectedAppointment?.status === 'checked_in'">
                                        <form method="POST" :action="selectedAppointment?.start_url" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-lg transition">
                                                ▶ Bắt đầu khám
                                            </button>
                                        </form>
                                    </template>
                                    <template x-if="selectedAppointment?.status === 'in_progress'">
                                        <button type="button"
                                            @click="openCompleteModal({ appointment_code: selectedAppointment.appointment_code, patient_name: selectedAppointment.patient_name, complete_url: selectedAppointment.complete_url })"
                                            class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition">
                                            ✓ Hoàn tất &amp; Ghi kết quả
                                        </button>
                                    </template>
                                    <button type="button"
                                        x-show="transferSpecialties.length > 0"
                                        @click="showTransferForm = !showTransferForm"
                                        class="px-3.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-bold rounded-lg transition">
                                        <span x-text="showTransferForm ? 'Ẩn chuyển khoa' : '⇄ Chuyển sang khoa khác'"></span>
                                    </button>
                                </div>
                            </div>

                            <div x-show="showTransferForm" x-transition
                                class="p-4 bg-amber-50/70 border border-amber-200 rounded-2xl space-y-3">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900">Phân bệnh nhân sang chuyên khoa phù hợp</h4>
                                    <p class="text-xs text-amber-800 mt-0.5">
                                        Phiếu hẹn sẽ được chuyển sang hàng đợi <strong>Chờ khám</strong> của bác sĩ khoa mới kèm số thứ tự kế tiếp và thông báo cho bệnh nhân.
                                    </p>
                                </div>
                                <form method="POST" :action="selectedAppointment?.transfer_url" class="space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="transfer-specialty-id" class="block text-xs font-bold text-gray-700 mb-1">
                                                Chuyên khoa đích <span class="text-rose-500">*</span>
                                            </label>
                                            <select id="transfer-specialty-id" name="target_specialty_id" required
                                                x-model="transferSpecialtyId"
                                                @change="transferDoctorId = ''"
                                                class="w-full rounded-xl border-gray-300 text-xs focus:border-amber-500 focus:ring-amber-500">
                                                <option value="">-- Chọn chuyên khoa đúng --</option>
                                                <template x-for="sp in transferSpecialties" :key="sp.specialty_id">
                                                    <option :value="sp.specialty_id" x-text="sp.specialty_name"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="transfer-doctor-id" class="block text-xs font-bold text-gray-700 mb-1">
                                                Bác sĩ tiếp nhận <span class="text-gray-400 font-normal">(Tùy chọn)</span>
                                            </label>
                                            <select id="transfer-doctor-id" name="target_doctor_id"
                                                x-model="transferDoctorId"
                                                :disabled="!transferSpecialtyId"
                                                class="w-full rounded-xl border-gray-300 text-xs focus:border-amber-500 focus:ring-amber-500 disabled:bg-gray-100">
                                                <option value="">Tự động phân bác sĩ phù hợp nhất</option>
                                                <template x-for="doc in transferDoctors" :key="doc.doctor_id">
                                                    <option :value="doc.doctor_id" x-text="doc.name + ' (' + doc.clinic_name + ')'"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="transfer-reason" class="block text-xs font-bold text-gray-700 mb-1">
                                            Lý do chuyển khoa <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea id="transfer-reason" name="transfer_reason" rows="2" maxlength="500" required
                                            x-model="transferReason"
                                            placeholder="VD: Bệnh nhân chọn nhầm khoa Nội tổng quát, triệu chứng đau họng/ho có đờm thuộc chuyên khoa Tai Mũi Họng."
                                            class="w-full rounded-xl border-gray-300 text-xs focus:border-amber-500 focus:ring-amber-500"></textarea>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="submit"
                                            class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                                            ⇄ Xác nhận chuyển khoa
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 flex justify-end shrink-0">
                    <button type="button" @click="symptomModalOpen = false"
                        class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 text-sm font-semibold rounded-lg transition">
                        Đóng
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Hoàn tất khám & Ghi nhận kết quả tóm tắt -->
        <div x-show="completeModalOpen" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @keydown.escape.window="completeModalOpen = false">
            <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full overflow-hidden"
                @click.away="completeModalOpen = false">
                <div class="bg-emerald-600 px-6 py-4 text-white flex items-center justify-between">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-emerald-100 font-semibold">Hoàn Tất Lượt Khám</p>
                        <h3 class="text-lg font-bold">
                            <span x-text="completeTarget?.patient_name"></span>
                            <span class="font-mono text-sm text-emerald-100 ml-1" x-text="'(' + (completeTarget?.appointment_code || '') + ')'"></span>
                        </h3>
                    </div>
                    <button type="button" @click="completeModalOpen = false"
                        class="text-emerald-100 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form method="POST" :action="completeTarget?.complete_url" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label for="doctor-examination-note" class="block text-sm font-bold text-gray-800 mb-1.5">
                            Kết quả khám & Lời dặn tóm tắt <span class="text-xs font-normal text-gray-500">(Hiển thị cho bệnh nhân xem lại)</span>
                        </label>
                        <textarea id="doctor-examination-note" name="examination_note" rows="4" maxlength="1000"
                            x-model="examinationNote"
                            placeholder="VD: Viêm họng cấp nhẹ. Dặn uống nhiều nước ấm, nghỉ ngơi và tái khám sau 5 ngày nếu còn sốt..."
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        <p class="text-xs text-gray-400 mt-1">Tối đa 1.000 ký tự. Có thể để trống nếu không có ghi chú bổ sung.</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                        <button type="button" @click="completeModalOpen = false"
                            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition">
                            Hủy
                        </button>
                        <button type="submit"
                            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-lg shadow-sm transition">
                            ✓ Xác Nhận Hoàn Tất
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
