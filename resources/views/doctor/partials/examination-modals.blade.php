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
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 mb-1">Kết quả khám &amp; Dặn dò đã ghi nhận</p>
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
                                    <label for="dashboard-transfer-specialty-id" class="block text-xs font-bold text-gray-700 mb-1">
                                        Chuyên khoa đích <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="dashboard-transfer-specialty-id" name="target_specialty_id" required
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
                                    <label for="dashboard-transfer-doctor-id" class="block text-xs font-bold text-gray-700 mb-1">
                                        Bác sĩ tiếp nhận <span class="text-gray-400 font-normal">(Tùy chọn)</span>
                                    </label>
                                    <select id="dashboard-transfer-doctor-id" name="target_doctor_id"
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
                                <label for="dashboard-transfer-reason" class="block text-xs font-bold text-gray-700 mb-1">
                                    Lý do chuyển khoa <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="dashboard-transfer-reason" name="transfer_reason" rows="2" maxlength="500" required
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
                <label for="dashboard-examination-note" class="block text-sm font-bold text-gray-800 mb-1.5">
                    Kết quả khám &amp; Lời dặn tóm tắt <span class="text-xs font-normal text-gray-500">(Hiển thị cho bệnh nhân xem lại)</span>
                </label>
                <textarea id="dashboard-examination-note" name="examination_note" rows="4" maxlength="1000"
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
