<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-2xl text-emerald-950 leading-tight flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-11 h-11 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-2xl shadow-sm shadow-emerald-600/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                        </path>
                    </svg>
                </span>
                <span>Đăng Ký Đặt Lịch Khám Bệnh Trực Tuyến (Booking Flow)</span>
            </h2>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-full self-start sm:self-center">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Hồ sơ: Đã xác thực CCCD
            </span>
        </div>
    </x-slot>

    @php
        $specialtiesJson = $specialties->map(fn($sp) => [
            'specialty_id' => $sp->specialty_id,
            'specialty_name' => $sp->specialty_name,
            'description' => $sp->description,
            'symptoms' => $sp->symptoms->map(fn($s) => $s->symptom_name)->values(),
            'doctors' => $sp->doctors->map(fn($d) => [
                'doctor_id' => $d->doctor_id,
                'name' => $d->user?->name,
                'degree' => $d->degree,
                'experience_years' => $d->experience_years,
                'bio' => $d->bio,
                'clinic_name' => $d->clinic?->clinic_name,
            ])->values(),
        ])->values();
    @endphp

    <div class="py-8" x-data="{
        symptomsText: '',
        loading: false,
        errorMessage: '',
        analysisResult: null,
        selectedSpecialtyId: null,
        specialties: {{ Js::from($specialtiesJson) }},
        availableDates: {{ Js::from($availableDates) }},
        selectedDoctorId: null,
        selectedDate: '{{ $availableDates->first()['value'] ?? date('Y-m-d') }}',
        schedules: [],
        queueSummary: null,
        loadingSchedules: false,
        scheduleError: '',
        selectedScheduleId: null,

        get selectedSpecialty() {
            return this.specialties.find(s => s.specialty_id === this.selectedSpecialtyId) || null;
        },

        get selectedDoctor() {
            if (!this.selectedSpecialty) return null;
            return this.selectedSpecialty.doctors.find(d => d.doctor_id === this.selectedDoctorId) || null;
        },

        get selectedSchedule() {
            return this.schedules.find(s => s.schedule_id === this.selectedScheduleId) || null;
        },

        get selectedDateLabel() {
            const found = this.availableDates.find(d => d.value === this.selectedDate);
            return found ? found.label : this.selectedDate;
        },

        fillSample(text) {
            this.symptomsText = text;
            this.errorMessage = '';
            this.analyzeSymptoms();
        },

        resolveAjaxError(response, payload, fallbackMessage) {
            if (response.status === 429) {
                return 'Bạn thao tác quá nhanh (vượt giới hạn 15 lần/phút). Vui lòng đợi ít giây rồi thử lại hoặc tự chọn chuyên khoa bên dưới.';
            }
            if (response.status === 403) {
                return payload?.message || 'Hồ sơ cá nhân của bạn chưa đầy đủ CCCD, SĐT và Ngày sinh. Vui lòng cập nhật hồ sơ trước khi tiếp tục.';
            }
            if (response.status === 419 || response.status === 401) {
                return 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang (F5) và đăng nhập lại.';
            }
            if (response.status === 422 && payload?.errors) {
                const firstFieldErrors = Object.values(payload.errors)[0];
                if (Array.isArray(firstFieldErrors) && firstFieldErrors.length > 0) {
                    return firstFieldErrors[0];
                }
            }
            return payload?.message || fallbackMessage;
        },

        async analyzeSymptoms() {
            this.errorMessage = '';
            if (!this.symptomsText || this.symptomsText.trim().length < 3) {
                this.errorMessage = 'Vui lòng nhập mô tả triệu chứng của bạn (ít nhất 3 ký tự).';
                return;
            }

            this.loading = true;
            try {
                const response = await fetch('{{ route('patient.symptoms.analyze') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ symptoms_text: this.symptomsText })
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.errorMessage = this.resolveAjaxError(
                        response,
                        payload,
                        'Không thể phân tích triệu chứng lúc này. Bạn có thể tự chọn chuyên khoa bên dưới.'
                    );
                    return;
                }

                this.analysisResult = payload.data;
                if (this.analysisResult?.recommended_specialty?.specialty_id) {
                    this.selectSpecialty(this.analysisResult.recommended_specialty.specialty_id);
                }
            } catch (e) {
                this.errorMessage = 'Đã xảy ra lỗi kết nối khi phân tích triệu chứng. Bạn có thể tự chọn chuyên khoa bên dưới.';
            } finally {
                this.loading = false;
            }
        },

        selectSpecialty(id) {
            if (this.selectedSpecialtyId !== id) {
                this.selectedSpecialtyId = id;
                this.selectedDoctorId = null;
                this.selectedScheduleId = null;
                this.schedules = [];
                this.queueSummary = null;
                this.scheduleError = '';
            }
        },

        chooseSpecialty(id) {
            this.selectSpecialty(id);
            const el = document.getElementById('step-select-specialty');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        selectDoctor(doctorId) {
            this.selectedDoctorId = doctorId;
            this.selectedScheduleId = null;
            this.fetchSchedules();
            this.$nextTick(() => {
                const el = document.getElementById('step-select-schedule');
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        selectDate(dateValue) {
            this.selectedDate = dateValue;
            this.selectedScheduleId = null;
            this.fetchSchedules();
        },

        async fetchSchedules() {
            if (!this.selectedDoctorId || !this.selectedDate) return;

            this.loadingSchedules = true;
            this.scheduleError = '';
            this.schedules = [];
            this.queueSummary = null;

            try {
                const params = new URLSearchParams({
                    doctor_id: this.selectedDoctorId,
                    work_date: this.selectedDate
                });
                const response = await fetch(`{{ route('patient.booking.schedules') }}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok || !payload.success) {
                    this.scheduleError = this.resolveAjaxError(
                        response,
                        payload,
                        'Không thể kiểm tra số thứ tự khám của bác sĩ.'
                    );
                    return;
                }

                this.schedules = payload.data || [];
                this.queueSummary = payload.queue_summary || null;
                this.selectedScheduleId = this.queueSummary?.recommended_schedule_id || null;
            } catch (e) {
                this.scheduleError = 'Lỗi kết nối khi tải thông tin bốc số khám. Vui lòng thử lại.';
            } finally {
                this.loadingSchedules = false;
            }
        }
    }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 shadow-sm">
                    <div class="font-bold text-sm mb-1">Không thể hoàn tất đặt lịch:</div>
                    <ul class="list-disc list-inside text-sm space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 shadow-sm text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Thanh Tiến Trình Đặt Lịch Medilab 4 Bước -->
            <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-4 sm:p-5">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80">
                        <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-display font-bold text-xs flex items-center justify-center shrink-0">1</span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-emerald-950 truncate">AI Triệu Chứng</p>
                            <p class="text-[11px] text-emerald-700 truncate">Tùy chọn định hướng</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl border transition"
                        :class="selectedSpecialtyId ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 border-slate-200/70'">
                        <span class="w-8 h-8 rounded-full font-display font-bold text-xs flex items-center justify-center shrink-0 transition"
                            :class="selectedSpecialtyId ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">2</span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">Khoa &amp; Bác Sĩ</p>
                            <p class="text-[11px] text-slate-500 truncate" x-text="selectedDoctor ? selectedDoctor.name : 'Chọn người khám'"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl border transition"
                        :class="selectedScheduleId ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 border-slate-200/70'">
                        <span class="w-8 h-8 rounded-full font-display font-bold text-xs flex items-center justify-center shrink-0 transition"
                            :class="selectedScheduleId ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">3</span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">Ngày &amp; Khung Giờ</p>
                            <p class="text-[11px] text-slate-500 truncate" x-text="selectedSchedule ? (selectedSchedule.start_time + ' - ' + selectedSchedule.end_time) : 'Chọn lịch trống'"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl border transition"
                        :class="selectedScheduleId ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-slate-50 border-slate-200/70'">
                        <span class="w-8 h-8 rounded-full font-display font-bold text-xs flex items-center justify-center shrink-0"
                            :class="selectedScheduleId ? 'bg-white text-emerald-700' : 'bg-slate-200 text-slate-600'">4</span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold truncate" :class="selectedScheduleId ? 'text-white' : 'text-slate-900'">Xác Nhận Phiếu</p>
                            <p class="text-[11px] truncate" :class="selectedScheduleId ? 'text-emerald-100' : 'text-slate-500'">Cấp mã QR tức thì</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thẻ xác thực bệnh nhân -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200/80 p-5 sm:p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 font-display font-extrabold text-lg flex items-center justify-center shrink-0">
                            {{ mb_substr(Auth::user()->name, 0, 1) }}
                        </div>
                        <div>
                            <h3 class="font-display text-lg font-bold text-slate-900">Bệnh nhân: {{ Auth::user()->name }}</h3>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm text-slate-600 mt-1">
                                <span>CCCD: <strong class="font-mono text-slate-900">{{ Auth::user()->cccd }}</strong></span>
                                <span class="text-slate-300">|</span>
                                <span>Điện thoại: <strong class="font-mono text-slate-900">{{ Auth::user()->phone }}</strong></span>
                                <span class="text-slate-300">|</span>
                                <span>Ngày sinh: <strong class="text-slate-900">{{ Auth::user()->dob?->format('d/m/Y') }}</strong></span>
                            </div>
                        </div>
                    </div>
                    <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-50 text-emerald-800 rounded-xl border border-emerald-200 text-xs font-bold self-start md:self-center">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1,1 0 00-1.414-1.414L9 10.586 7.707 9.293a1,1 0 00-1.414 1.414l2 2a1,1 0 001.414 0l4-4z"
                                clip-rule="evenodd"></path>
                        </svg>
                        Hồ sơ đã xác thực đầy đủ
                    </div>
                </div>
            </div>

            <!-- BƯỚC 1: TRỢ LÝ AI PHÂN TÍCH TRIỆU CHỨNG & GỢI Ý CHUYÊN KHOA -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-emerald-200/80">
                <div class="bg-gradient-to-r from-emerald-900 via-emerald-700 to-teal-600 px-6 py-4 text-white flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="p-2.5 bg-white/15 backdrop-blur-sm rounded-xl border border-white/20">
                            <svg class="w-6 h-6 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z">
                                </path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-display text-lg font-bold text-white">Bước 1 (Tùy chọn): Trợ lý AI Phân tích Triệu chứng &amp; Gợi ý Chuyên khoa</h3>
                            <p class="text-xs text-emerald-100/90 mt-0.5">Mô tả cảm giác khó chịu của bạn bằng ngôn ngữ tự nhiên để hệ thống định hướng chuyên khoa phù hợp nhất</p>
                        </div>
                    </div>
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 bg-white/15 border border-white/20 text-emerald-50 text-xs font-semibold rounded-full shrink-0">
                        AI &amp; Smart Matcher
                    </span>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label for="symptoms_text" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Mô tả triệu chứng hoặc tình trạng sức khỏe của bạn:
                        </label>
                        <textarea id="symptoms_text" x-model="symptomsText" rows="3"
                            class="w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm placeholder:text-slate-400"
                            placeholder="Ví dụ: Tôi bị đau họng, ho có đờm và nghẹt mũi từ hôm qua..."></textarea>
                    </div>

                    <!-- Các mẫu câu triệu chứng thử nhanh -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-slate-500 font-semibold">Mẫu thử nhanh:</span>
                        <button type="button" @click="fillSample('Tôi bị đau họng, ho có đờm và nghẹt mũi 2 ngày nay')"
                            class="px-3 py-1.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 text-slate-700 rounded-full border border-slate-200 font-medium transition">
                            Đau họng, ho có đờm, nghẹt mũi
                        </button>
                        <button type="button" @click="fillSample('Tôi bị đau bụng âm ỉ, buồn nôn và sốt cao từ hôm qua')"
                            class="px-3 py-1.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 text-slate-700 rounded-full border border-slate-200 font-medium transition">
                            Đau bụng, buồn nôn, sốt cao
                        </button>
                        <button type="button" @click="fillSample('Da nổi mẩn đỏ, ngứa ngáy khắp người và có mụn nước')"
                            class="px-3 py-1.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 text-slate-700 rounded-full border border-slate-200 font-medium transition">
                            Nổi mẩn đỏ, ngứa ngáy, mụn nước
                        </button>
                        <button type="button" @click="fillSample('Tôi bị đau lưng, nhức mỏi khớp gối và tê bì chân tay')"
                            class="px-3 py-1.5 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 text-slate-700 rounded-full border border-slate-200 font-medium transition">
                            Đau lưng, mỏi khớp gối, tê bì
                        </button>
                    </div>

                    <!-- Thông báo lỗi nếu có -->
                    <template x-if="errorMessage">
                        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl"
                            x-text="errorMessage"></div>
                    </template>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
                        <p class="text-xs text-slate-500">
                            * Bạn có thể bấm nút phân tích AI hoặc bỏ qua bước này để tự chọn chuyên khoa bên dưới.
                        </p>
                        <button type="button" @click="analyzeSymptoms()" :disabled="loading"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 text-white text-sm font-bold rounded-xl shadow-sm shadow-emerald-600/20 transition cursor-pointer">
                            <svg x-show="!loading" class="w-5 h-5 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                            <svg x-show="loading" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="loading ? 'AI đang phân tích triệu chứng...' : 'Bấm để AI Phân Tích & Gợi Ý Chuyên Khoa'"></span>
                        </button>
                    </div>

                    <!-- KẾT QUẢ PHÂN TÍCH TRIỆU CHỨNG -->
                    <template x-if="analysisResult">
                        <div class="mt-4 p-5 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/60 rounded-2xl border border-emerald-200 space-y-4">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-emerald-100 pb-3">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Kết quả định hướng chuyên khoa</span>
                                    <h4 class="font-display text-lg font-extrabold text-slate-900 mt-0.5">
                                        Chuyên khoa đề xuất:
                                        <span class="text-emerald-700 underline decoration-emerald-400"
                                            x-text="analysisResult.recommended_specialty.specialty_name"></span>
                                    </h4>
                                </div>
                                <span class="px-3 py-1 bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold rounded-full self-start md:self-center"
                                    x-text="analysisResult.analysis_mode === 'ai_llm' ? 'Phân tích bởi AI LLM' : 'Phân tích bởi Smart Matcher'">
                                </span>
                            </div>

                            <div>
                                <p class="text-xs font-bold text-slate-700 mb-2">Triệu chứng lâm sàng nhận diện được:</p>
                                <template x-if="analysisResult.extracted_symptoms.length > 0">
                                    <div class="flex flex-wrap gap-2">
                                        <template x-for="sym in analysisResult.extracted_symptoms" :key="sym.symptom_id">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white text-emerald-800 border border-emerald-200 rounded-full text-xs font-semibold shadow-sm">
                                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                                <span x-text="sym.symptom_name"></span>
                                                <span class="text-slate-400 font-normal" x-text="'(' + sym.specialty_name + ')'"></span>
                                            </span>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="analysisResult.extracted_symptoms.length === 0">
                                    <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 px-3.5 py-2.5 rounded-xl">
                                        Chưa nhận diện được triệu chứng đặc thù trong danh mục 19 triệu chứng chuẩn. Hệ thống gợi ý khám sàng lọc tại <strong>Nội tổng quát</strong>.
                                    </p>
                                </template>
                            </div>

                            <p class="text-sm text-slate-700 bg-white p-3.5 rounded-xl border border-slate-200/80"
                                x-text="analysisResult.recommended_specialty.confidence_reason"></p>

                            <p class="text-xs text-slate-500 italic" x-text="analysisResult.disclaimer"></p>

                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <button type="button"
                                    @click="chooseSpecialty(analysisResult.recommended_specialty.specialty_id)"
                                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                                    Tiếp tục với chuyên khoa <span x-text="analysisResult.recommended_specialty.specialty_name"></span>
                                </button>
                                <button type="button"
                                    @click="document.getElementById('step-select-specialty').scrollIntoView({ behavior: 'smooth' })"
                                    class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold rounded-xl transition">
                                    Tự chọn chuyên khoa khác
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- BƯỚC 2: CHỌN CHUYÊN KHOA & XEM BÁC SĨ PHỤ TRÁCH -->
            <div id="step-select-specialty" class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200/80 p-6 space-y-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Lựa chọn chuyên môn</span>
                        <h3 class="font-display text-xl font-bold text-slate-900 mt-0.5">Bước 2: Chọn Chuyên Khoa &amp; Bác Sĩ Phụ Trách</h3>
                        <p class="text-sm text-slate-500 mt-0.5">Bạn có thể giữ chuyên khoa do AI gợi ý hoặc chủ động bấm chọn bất kỳ chuyên khoa nào dưới đây</p>
                    </div>
                </div>

                <!-- Danh sách chuyên khoa -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <template x-for="sp in specialties" :key="sp.specialty_id">
                        <div @click="selectSpecialty(sp.specialty_id)"
                            :class="selectedSpecialtyId === sp.specialty_id
                                ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500 shadow-sm'
                                : 'border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/20 bg-white'"
                            class="cursor-pointer rounded-2xl border p-5 transition flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2.5">
                                    <h4 class="font-display font-bold text-slate-900 text-base" x-text="sp.specialty_name"></h4>
                                    <template x-if="selectedSpecialtyId === sp.specialty_id">
                                        <span class="px-2.5 py-0.5 bg-emerald-600 text-white text-[11px] font-bold rounded-full shrink-0">Đang chọn</span>
                                    </template>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed line-clamp-3" x-text="sp.description"></p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <span class="font-medium" x-text="sp.doctors.length + ' Bác sĩ phụ trách'"></span>
                                <span class="text-emerald-600 font-bold">Chọn khoa &rarr;</span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Danh sách Bác sĩ thuộc chuyên khoa đang chọn -->
                <template x-if="selectedSpecialty">
                    <div class="pt-5 border-t border-slate-100 space-y-4">
                        <h4 class="font-display font-bold text-slate-900 text-base">
                            Chọn Bác sĩ chuyên khoa <span class="text-emerald-700" x-text="selectedSpecialty.specialty_name"></span>:
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <template x-for="doc in selectedSpecialty.doctors" :key="doc.doctor_id">
                                <div @click="selectDoctor(doc.doctor_id)"
                                    :class="selectedDoctorId === doc.doctor_id
                                        ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500 shadow-sm'
                                        : 'border-slate-200 hover:border-emerald-300 bg-slate-50/50 hover:bg-white'"
                                    class="cursor-pointer p-5 rounded-2xl border transition flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white font-display font-bold text-base flex items-center justify-center shrink-0 shadow-sm">
                                        BS
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <span class="inline-block px-2.5 py-0.5 bg-emerald-100 text-emerald-800 text-xs font-bold rounded-full"
                                                x-text="doc.degree"></span>
                                            <template x-if="selectedDoctorId === doc.doctor_id">
                                                <span class="px-2.5 py-0.5 bg-emerald-600 text-white text-xs font-bold rounded-full">Đã chọn</span>
                                            </template>
                                        </div>
                                        <h5 class="font-display font-bold text-slate-900 text-base mt-1" x-text="doc.name"></h5>
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed" x-text="doc.bio"></p>
                                        <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-xs text-slate-500">
                                            <span>
                                                Kinh nghiệm: <strong class="text-slate-700" x-text="doc.experience_years + ' năm'"></strong> &bull;
                                                <strong class="text-slate-700" x-text="doc.clinic_name"></strong>
                                            </span>
                                            <span class="text-emerald-600 font-bold whitespace-nowrap">Xem lịch &rarr;</span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- BƯỚC 3: CHỌN NGÀY KHÁM & LẤY SỐ THỨ TỰ -->
            <template x-if="selectedDoctor">
                <div id="step-select-schedule" class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200/80 p-6 space-y-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between border-b border-slate-100 pb-4 gap-2">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Bốc số thứ tự trực tuyến</span>
                            <h3 class="font-display text-xl font-bold text-slate-900 mt-0.5">Bước 3: Chọn Ngày Khám &amp; Lấy Số Thứ Tự</h3>
                            <p class="text-sm text-slate-500 mt-0.5">
                                Bác sĩ phụ trách: <strong class="text-emerald-700" x-text="selectedDoctor.degree + ' ' + selectedDoctor.name"></strong>
                                (<span x-text="selectedDoctor.clinic_name"></span>) &bull; Khám tuần tự theo STT, ai đăng ký trước ưu tiên trước.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <label class="block text-sm font-bold text-slate-700">Chọn ngày khám (7 ngày tới):</label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="d in availableDates" :key="d.value">
                                <button type="button" @click="selectDate(d.value)"
                                    :class="selectedDate === d.value
                                        ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm'
                                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-400 hover:bg-emerald-50/40'"
                                    class="px-4 py-2 rounded-xl border text-sm font-semibold transition"
                                    x-text="d.label">
                                </button>
                            </template>
                        </div>
                    </div>

                    <template x-if="loadingSchedules">
                        <div class="py-10 text-center text-sm font-medium text-emerald-700 bg-emerald-50/40 rounded-2xl border border-emerald-100">
                            Đang kiểm tra lượt tiếp nhận &amp; số thứ tự khám của bác sĩ...
                        </div>
                    </template>

                    <template x-if="scheduleError && !loadingSchedules">
                        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm text-rose-700" x-text="scheduleError"></div>
                    </template>

                    <template x-if="!loadingSchedules && !scheduleError && queueSummary && !queueSummary.is_bookable">
                        <div class="p-8 rounded-2xl bg-slate-50 border border-slate-200 text-center text-sm text-slate-600"
                            x-text="queueSummary.unavailable_reason || 'Bác sĩ chưa mở lượt tiếp nhận trong ngày này. Vui lòng chọn ngày khác.'">
                        </div>
                    </template>

                    <template x-if="!loadingSchedules && !scheduleError && queueSummary && queueSummary.is_bookable">
                        <div class="p-5 rounded-2xl bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-600 text-white">
                                    Sẵn sàng bốc số trong ngày
                                </span>
                                <p class="text-sm text-slate-700 pt-1">
                                    Ngày khám: <strong class="text-slate-900" x-text="selectedDateLabel"></strong>
                                    &bull; Còn nhận thêm <strong class="text-emerald-700" x-text="queueSummary.remaining_slots"></strong> lượt khám.
                                </p>
                                <p class="text-xs text-slate-500">
                                    Hệ thống khám theo thứ tự bốc số giống bệnh viện — không phụ thuộc khung giờ. Ai đăng ký online hoặc bốc số tại quầy trước sẽ nhận STT nhỏ hơn và được gọi khám trước.
                                </p>
                            </div>
                            <div class="shrink-0 px-5 py-3 rounded-2xl bg-white border-2 border-emerald-500/40 text-center shadow-xs">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">STT dự kiến</p>
                                <p class="font-mono text-3xl font-extrabold text-emerald-800 mt-0.5"
                                    x-text="'#' + queueSummary.next_queue_number"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <!-- BƯỚC 4: XÁC NHẬN THÔNG TIN & BỐC SỐ THỨ TỰ -->
            <template x-if="queueSummary && queueSummary.is_bookable">
                <div id="step-confirm-booking" class="bg-white overflow-hidden shadow-md rounded-2xl border-2 border-emerald-500/40 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Hoàn tất bốc số</span>
                            <h3 class="font-display text-xl font-bold text-slate-900 mt-0.5">Bước 4: Xác Nhận Thông Tin &amp; Lấy Số Thứ Tự Khám</h3>
                            <p class="text-sm text-slate-500 mt-0.5">Vui lòng kiểm tra kỹ thông tin trước khi xác nhận lấy số thứ tự và nhận phiếu hẹn QR</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gradient-to-br from-emerald-50/80 via-white to-teal-50/60 border border-emerald-200/80 rounded-2xl p-5 text-sm">
                        <div>
                            <span class="text-slate-500">Chuyên khoa:</span>
                            <strong class="text-slate-900 ml-1" x-text="selectedSpecialty?.specialty_name"></strong>
                        </div>
                        <div>
                            <span class="text-slate-500">Bác sĩ:</span>
                            <strong class="text-slate-900 ml-1" x-text="selectedDoctor?.degree + ' ' + selectedDoctor?.name"></strong>
                        </div>
                        <div>
                            <span class="text-slate-500">Cơ sở:</span>
                            <strong class="text-slate-900 ml-1" x-text="selectedDoctor?.clinic_name"></strong>
                        </div>
                        <div>
                            <span class="text-slate-500">Ngày khám &amp; STT dự kiến:</span>
                            <strong class="text-emerald-700 font-mono ml-1"
                                x-text="selectedDateLabel + ' • STT #' + queueSummary.next_queue_number"></strong>
                        </div>
                        <template x-if="symptomsText && symptomsText.trim().length > 0">
                            <div class="md:col-span-2 pt-3 border-t border-emerald-100">
                                <span class="text-slate-500">Triệu chứng mô tả:</span>
                                <span class="text-slate-800 ml-1 font-medium" x-text="symptomsText"></span>
                            </div>
                        </template>
                    </div>

                    <form method="POST" action="{{ route('patient.booking.store') }}"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        @csrf
                        <input type="hidden" name="doctor_id" :value="selectedDoctorId">
                        <input type="hidden" name="work_date" :value="selectedDate">
                        <input type="hidden" name="symptom_description" :value="symptomsText">
                        <input type="hidden" name="ai_extracted_data"
                            :value="analysisResult ? JSON.stringify(analysisResult) : ''">

                        <p class="text-xs text-slate-500">
                            Lưu ý: Số thứ tự sẽ được cấp chính thức ngay khi xác nhận và được giữ nguyên quyền ưu tiên khi bạn quét mã QR Check-in tại quầy Lễ tân.
                        </p>

                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/20 transition whitespace-nowrap">
                            Xác Nhận Lấy Số Thứ Tự &rarr;
                        </button>
                    </form>
                </div>
            </template>
        </div>
    </div>
</x-app-layout>
