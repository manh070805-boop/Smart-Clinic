<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-xl sm:text-2xl text-slate-900 leading-tight flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-9 h-9 bg-emerald-50 text-emerald-700 border border-emerald-200/70 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </span>
                Không Gian Bác Sĩ
            </h2>
            <div class="flex items-center gap-2.5">
                <span class="px-3 py-1 bg-slate-100 text-slate-700 text-xs font-semibold rounded-full whitespace-nowrap">
                    Ngày {{ $todayLabel }}
                </span>
                <a href="{{ route('doctor.queue.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-xs transition whitespace-nowrap">
                    Mở hàng đợi khám &rarr;
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6" x-data="{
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
            if (!data) return;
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
            if (!data) return;
            this.symptomModalOpen = false;
            this.completeTarget = data;
            this.examinationNote = '';
            this.completeModalOpen = true;
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div role="status" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center gap-3 shadow-theme-xs text-sm">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl space-y-1 shadow-theme-xs text-sm">
                    <div class="font-bold">Không thể thực hiện thao tác:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            {{-- Thông tin ca trực bác sĩ --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bác sĩ phụ trách</p>
                    <h3 class="text-lg font-bold text-slate-900 mt-0.5">
                        {{ $doctor?->degree ? $doctor->degree . ' ' : '' }}{{ Auth::user()->name }}
                    </h3>
                    <p class="text-sm text-slate-600 mt-0.5">
                        Chuyên khoa: <span class="font-semibold text-emerald-700">{{ $doctor?->specialty?->specialty_name ?? 'Chưa phân khoa' }}</span>
                        <span class="mx-1.5 text-slate-300">&bull;</span>
                        Cơ sở: <span class="font-semibold text-slate-800">{{ $doctor?->clinic?->clinic_name ?? 'Smart Clinic Vinh' }}</span>
                    </p>
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-semibold whitespace-nowrap">
                        {{ $todaySchedules->count() }} ca trực hôm nay
                    </span>
                </div>
            </div>

            {{-- Số liệu khám hôm nay --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="{{ route('doctor.queue.index') }}"
                    class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-theme-xs hover:border-slate-300 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tổng lượt hôm nay</p>
                    <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $summary['total'] ?? 0 }}</p>
                    <p class="text-xs text-slate-400 mt-1">Chưa tiếp đón: {{ $summary['pending'] ?? 0 }}</p>
                </a>
                <a href="{{ route('doctor.queue.index', ['status' => 'checked_in']) }}"
                    class="bg-white p-5 rounded-2xl border border-indigo-200/80 shadow-theme-xs hover:border-indigo-400 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-700">Đang chờ khám</p>
                    <p class="text-3xl font-extrabold text-indigo-700 mt-1.5">{{ $summary['checked_in'] ?? 0 }}</p>
                    <p class="text-xs text-indigo-500/80 mt-1">Đã qua quầy tiếp đón</p>
                </a>
                <a href="{{ route('doctor.queue.index', array_filter(['status' => 'in_progress', 'date' => $currentInProgress?->appointment_date?->format('Y-m-d')])) }}"
                    class="bg-white p-5 rounded-2xl border border-sky-200/80 shadow-theme-xs hover:border-sky-400 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-sky-700">Đang thăm khám</p>
                    <p class="text-3xl font-extrabold text-sky-700 mt-1.5">{{ $summary['in_progress'] ?? 0 }}</p>
                    <p class="text-xs text-sky-500/80 mt-1">Trong phòng khám</p>
                </a>
                <a href="{{ route('doctor.queue.index', ['status' => 'completed']) }}"
                    class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-theme-xs hover:border-emerald-400 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Đã hoàn thành</p>
                    <p class="text-3xl font-extrabold text-emerald-700 mt-1.5">{{ $summary['completed'] ?? 0 }}</p>
                    <p class="text-xs text-emerald-600/80 mt-1">Đã ghi kết quả khám</p>
                </a>
            </div>

            {{-- Trạng thái phòng khám & Khung giờ trực --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-theme-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-base text-slate-900">Lượt khám hiện tại / tiếp theo</h4>
                        <a href="{{ route('doctor.queue.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            Xem toàn bộ &rarr;
                        </a>
                    </div>
                    @if ($currentInProgress)
                        @php
                            $currentStartedAt = $currentInProgress->effectiveExamStartedAt();
                            $currentElapsedSeconds = $currentInProgress->examElapsedSeconds($serverNowMs ?? null);
                            $currentFormattedElapsed = $currentInProgress->formattedExamElapsed($serverNowMs ?? null);
                            $currentPayload = $modalPayloads[$currentInProgress->appointment_id] ?? null;
                        @endphp
                        <div class="p-4 rounded-xl bg-sky-50 border border-sky-200 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-600 text-white whitespace-nowrap">
                                            Đang khám &bull; STT #{{ $currentInProgress->queue_number ?? '—' }}
                                        </span>
                                        @if ($currentStartedAt)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-sky-800 border border-sky-200 font-mono whitespace-nowrap"
                                                x-data="examElapsedTimer({{ $currentElapsedSeconds }})">
                                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                                                <span>Bắt đầu {{ $currentStartedAt->format('H:i') }}</span>
                                                <span class="text-sky-300">&bull;</span>
                                                <span x-text="formatted">{{ $currentFormattedElapsed }}</span>
                                            </span>
                                        @endif
                                    </div>
                                    <button type="button"
                                        @click="openSymptomModal(@js($currentPayload))"
                                        class="font-bold text-slate-900 hover:text-emerald-700 hover:underline mt-1.5 text-left block">
                                        {{ $currentInProgress->patient?->name }}
                                    </button>
                                    <div class="text-xs text-slate-600 font-mono mt-0.5">
                                        {{ $currentInProgress->appointment_code }} &bull; Ngày khám {{ $currentInProgress->appointment_date?->format('d/m/Y') }}
                                    </div>
                                    @if ($currentInProgress->symptom_description)
                                        <p class="text-xs text-slate-600 mt-1 line-clamp-2">{{ $currentInProgress->symptom_description }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-sky-200/70">
                                <button type="button"
                                    @click="openSymptomModal(@js($currentPayload))"
                                    class="px-3 py-1.5 bg-white hover:bg-sky-100 text-sky-800 border border-sky-300 text-xs font-semibold rounded-xl transition whitespace-nowrap">
                                    Xem chi tiết
                                </button>
                                <button type="button"
                                    @click="openCompleteModal({ appointment_code: @js($currentInProgress->appointment_code), patient_name: @js($currentInProgress->patient?->name), complete_url: @js(route('doctor.appointments.complete', $currentInProgress)) })"
                                    class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                                    ✓ Hoàn tất &amp; Ghi kết quả
                                </button>
                                @if (! empty($transferSpecialties))
                                    <button type="button"
                                        @click="openSymptomModal(@js($currentPayload), true)"
                                        class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-semibold rounded-xl transition whitespace-nowrap">
                                        ⇄ Chuyển khoa
                                    </button>
                                @endif
                            </div>
                        </div>
                        @if ($nextCheckedIn)
                            @php $nextPayload = $modalPayloads[$nextCheckedIn->appointment_id] ?? null; @endphp
                            <div class="px-3.5 py-2.5 rounded-xl bg-indigo-50/70 border border-indigo-200/80 flex items-center justify-between gap-2 text-xs">
                                <div class="text-indigo-900 truncate">
                                    <span class="font-bold text-indigo-700">Sắp khám tiếp theo:</span>
                                    <span class="font-mono font-semibold ml-1">#{{ $nextCheckedIn->queue_number ?? '—' }}</span>
                                    <span class="mx-1">&mdash;</span>
                                    <button type="button"
                                        @click="openSymptomModal(@js($nextPayload))"
                                        class="font-semibold hover:underline">
                                        {{ $nextCheckedIn->patient?->name }}
                                    </button>
                                    <span class="font-mono text-indigo-600/90 ml-1">({{ $nextCheckedIn->appointment_date?->format('d/m/Y') }})</span>
                                </div>
                                <button type="button"
                                    @click="openSymptomModal(@js($nextPayload))"
                                    class="font-semibold text-indigo-700 hover:underline whitespace-nowrap shrink-0">
                                    Chi tiết &rarr;
                                </button>
                            </div>
                        @endif
                    @elseif ($nextCheckedIn)
                        @php $nextPayload = $modalPayloads[$nextCheckedIn->appointment_id] ?? null; @endphp
                        <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200 space-y-3">
                            <div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white whitespace-nowrap">
                                    Sẵn sàng gọi &bull; STT #{{ $nextCheckedIn->queue_number ?? '—' }}
                                </span>
                                <button type="button"
                                    @click="openSymptomModal(@js($nextPayload))"
                                    class="font-bold text-slate-900 hover:text-emerald-700 hover:underline mt-1.5 text-left block">
                                    {{ $nextCheckedIn->patient?->name }}
                                </button>
                                <div class="text-xs text-slate-600 font-mono mt-0.5">{{ $nextCheckedIn->appointment_code }} &bull; Ngày khám {{ $nextCheckedIn->appointment_date?->format('d/m/Y') }}</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-indigo-200/70">
                                <form method="POST" action="{{ route('doctor.appointments.start', $nextCheckedIn) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="px-3.5 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl shadow-xs transition whitespace-nowrap">
                                        ▶ Gọi số #{{ $nextCheckedIn->queue_number ?? '—' }} vào khám
                                    </button>
                                </form>
                                <button type="button"
                                    @click="openSymptomModal(@js($nextPayload))"
                                    class="px-3 py-1.5 bg-white hover:bg-indigo-100 text-indigo-800 border border-indigo-300 text-xs font-semibold rounded-xl transition whitespace-nowrap">
                                    Xem chi tiết
                                </button>
                                @if (! empty($transferSpecialties))
                                    <button type="button"
                                        @click="openSymptomModal(@js($nextPayload), true)"
                                        class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-semibold rounded-xl transition whitespace-nowrap">
                                        ⇄ Chuyển khoa
                                    </button>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-sm text-slate-500">
                            Hiện chưa có bệnh nhân nào đang chờ trong phòng khám hôm nay.
                        </div>
                    @endif
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-theme-xs space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="font-bold text-base text-slate-900">Thứ tự hàng đợi chờ khám (Theo STT)</h4>
                            <p class="text-xs text-slate-500 mt-0.5">Khám tuần tự theo số bốc — ai đăng ký / đến trước ưu tiên trước.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                            {{ ($upcomingWaiting ?? collect())->count() }} số đang chờ
                        </span>
                    </div>
                    @if (($upcomingWaiting ?? collect())->isEmpty())
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-sm text-slate-500">
                            Hiện chưa có số thứ tự nào đang chờ gọi khám.
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach ($upcomingWaiting as $idx => $waitingItem)
                                @php $waitingPayload = $modalPayloads[$waitingItem->appointment_id] ?? null; @endphp
                                <div @class([
                                    'px-3.5 py-2.5 rounded-xl border flex items-center justify-between gap-2 text-xs transition',
                                    'bg-indigo-50/80 border-indigo-200' => $idx === 0,
                                    'bg-slate-50/70 border-slate-200/80' => $idx > 0,
                                ])>
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span @class([
                                            'inline-flex items-center justify-center px-2.5 py-1 rounded-lg font-mono font-extrabold text-xs shrink-0',
                                            'bg-indigo-600 text-white' => $idx === 0,
                                            'bg-white text-indigo-700 border border-indigo-200' => $idx > 0,
                                        ])>
                                            #{{ $waitingItem->queue_number ?? '—' }}
                                        </span>
                                        <div class="min-w-0">
                                            <button type="button"
                                                @click="openSymptomModal(@js($waitingPayload))"
                                                class="font-bold text-slate-900 hover:text-emerald-700 hover:underline truncate block text-left">
                                                {{ $waitingItem->patient?->name }}
                                            </button>
                                            <p class="text-[11px] text-slate-500 font-mono truncate">
                                                {{ $waitingItem->appointment_code }} &bull; {{ $waitingItem->appointment_date?->format('d/m/Y') }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($idx === 0 && ! $currentInProgress)
                                            <form method="POST" action="{{ route('doctor.appointments.start', $waitingItem) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="px-2.5 py-1 bg-teal-600 hover:bg-teal-700 text-white text-[11px] font-bold rounded-lg transition whitespace-nowrap">
                                                    ▶ Gọi khám
                                                </button>
                                            </form>
                                        @else
                                            <button type="button"
                                                @click="openSymptomModal(@js($waitingPayload))"
                                                class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-semibold rounded-lg transition whitespace-nowrap">
                                                Chi tiết
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Danh sách bệnh nhân trong ngày --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-theme-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <h4 class="font-bold text-base text-slate-900">Danh sách bệnh nhân đang khám &amp; sắp khám hôm nay</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Ưu tiên hiển thị ca đang khám (kèm giờ bắt đầu và thời gian đang khám) cùng bệnh nhân sắp khám theo số thứ tự.</p>
                    </div>
                    <a href="{{ route('doctor.queue.index') }}"
                        class="text-xs font-semibold text-emerald-700 hover:underline whitespace-nowrap">
                        Mở bảng hàng đợi đầy đủ &rarr;
                    </a>
                </div>

                @if ($todayQueue->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500">
                        Chưa có lịch hẹn nào được ghi nhận cho hôm nay.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 text-center">STT</th>
                                    <th class="px-4 py-3 text-left">Ngày / Mã phiếu</th>
                                    <th class="px-4 py-3 text-left">Bệnh nhân</th>
                                    <th class="px-4 py-3 text-left">Triệu chứng</th>
                                    <th class="px-4 py-3 text-center">Trạng thái</th>
                                    <th class="px-4 py-3 text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($todayQueue as $item)
                                    @php $itemPayload = $modalPayloads[$item->appointment_id] ?? null; @endphp
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="px-4 py-3 text-center">
                                            @if ($item->queue_number)
                                                <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-mono font-bold text-xs">
                                                    #{{ $item->queue_number }}
                                                </span>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <button type="button"
                                                @click="openSymptomModal(@js($itemPayload))"
                                                class="font-mono font-semibold text-blue-700 hover:text-emerald-700 hover:underline block">
                                                {{ $item->appointment_code }}
                                            </button>
                                            <div class="font-mono text-xs text-slate-500">
                                                {{ $item->appointment_date?->format('d/m/Y') }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <button type="button"
                                                @click="openSymptomModal(@js($itemPayload))"
                                                class="font-semibold text-slate-900 hover:text-emerald-700 hover:underline text-left">
                                                {{ $item->patient?->name }}
                                            </button>
                                            <div class="text-xs text-slate-500 font-mono">{{ $item->patient?->phone ?? '—' }}</div>
                                            @if ($item->transferred_from_doctor_id)
                                                <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                    Chuyển từ {{ $item->transferredFromDoctor?->specialty?->specialty_name ?? 'khoa khác' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 max-w-xs">
                                            <p class="text-xs text-slate-600 line-clamp-2">
                                                {{ $item->symptom_description ?: 'Chưa có mô tả triệu chứng' }}
                                            </p>
                                            <button type="button"
                                                @click="openSymptomModal(@js($itemPayload))"
                                                class="mt-1 inline-flex items-center text-[11px] font-semibold text-emerald-700 hover:underline">
                                                Xem chi tiết &amp; xử lý &rarr;
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            @if ($item->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
                                                @php
                                                    $rowStartedAt = $item->effectiveExamStartedAt();
                                                    $rowElapsedSeconds = $item->examElapsedSeconds($serverNowMs ?? null);
                                                    $rowFormattedElapsed = $item->formattedExamElapsed($serverNowMs ?? null);
                                                @endphp
                                                <div class="inline-flex flex-col items-center gap-1">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800 whitespace-nowrap">Đang khám</span>
                                                    @if ($rowStartedAt)
                                                        <span class="inline-flex items-center gap-1 text-[11px] font-mono text-sky-700 font-semibold"
                                                            x-data="examElapsedTimer({{ $rowElapsedSeconds }})">
                                                            <span>Bắt đầu {{ $rowStartedAt->format('H:i') }}</span>
                                                            <span>&bull;</span>
                                                            <span x-text="formatted">{{ $rowFormattedElapsed }}</span>
                                                        </span>
                                                    @endif
                                                </div>
                                            @elseif ($item->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 whitespace-nowrap">Chờ khám</span>
                                            @elseif ($item->status === \App\Models\Appointment::STATUS_COMPLETED)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 whitespace-nowrap">Hoàn thành</span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 whitespace-nowrap">Chờ tiếp đón</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            @if ($item->status === \App\Models\Appointment::STATUS_CHECKED_IN)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <form method="POST" action="{{ route('doctor.appointments.start', $item) }}" class="inline">
                                                        @csrf
                                                        <button type="submit"
                                                            class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg transition">
                                                            ▶ Bắt đầu khám
                                                        </button>
                                                    </form>
                                                    @if (! empty($transferSpecialties))
                                                        <button type="button"
                                                            @click="openSymptomModal(@js($itemPayload), true)"
                                                            class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold rounded-lg transition">
                                                            ⇄ Chuyển khoa
                                                        </button>
                                                    @endif
                                                </div>
                                            @elseif ($item->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button"
                                                        @click="openCompleteModal({ appointment_code: @js($item->appointment_code), patient_name: @js($item->patient?->name), complete_url: @js(route('doctor.appointments.complete', $item)) })"
                                                        class="inline-flex items-center px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition">
                                                        ✓ Ghi kết quả
                                                    </button>
                                                    @if (! empty($transferSpecialties))
                                                        <button type="button"
                                                            @click="openSymptomModal(@js($itemPayload), true)"
                                                            class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold rounded-lg transition">
                                                            ⇄ Chuyển khoa
                                                        </button>
                                                    @endif
                                                </div>
                                            @else
                                                <button type="button"
                                                    @click="openSymptomModal(@js($itemPayload))"
                                                    class="text-xs font-semibold text-slate-600 hover:text-emerald-700 hover:underline">
                                                    Chi tiết
                                                </button>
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

        @include('doctor.partials.examination-modals')
    </div>

    <script>
        window.examElapsedTimer = function(initialSeconds) {
            return {
                baseSeconds: Math.max(0, Number(initialSeconds) || 0),
                startedClientAt: Date.now(),
                elapsedSeconds: Math.max(0, Number(initialSeconds) || 0),
                timerId: null,
                init() {
                    this.updateElapsed();
                    this.timerId = setInterval(() => this.updateElapsed(), 1000);
                },
                destroy() {
                    if (this.timerId) {
                        clearInterval(this.timerId);
                        this.timerId = null;
                    }
                },
                updateElapsed() {
                    const delta = Math.max(0, Math.floor((Date.now() - this.startedClientAt) / 1000));
                    this.elapsedSeconds = this.baseSeconds + delta;
                },
                get formatted() {
                    const hrs = Math.floor(this.elapsedSeconds / 3600);
                    const mins = Math.floor((this.elapsedSeconds % 3600) / 60);
                    const secs = this.elapsedSeconds % 60;
                    const pad = (n) => String(n).padStart(2, '0');
                    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
                },
            };
        };
    </script>
</x-app-layout>
