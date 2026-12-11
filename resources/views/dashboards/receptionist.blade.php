<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                        </path>
                    </svg>
                </span>
                Bàn Tiếp Đón Lễ Tân (Receptionist Desk)
            </h2>
            <span class="px-3 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 text-sm font-semibold rounded-full">
                Vai trò: Lễ tân tiếp đón
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Thẻ chào mừng -->
            <div
                class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-100 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Nhân viên tiếp đón: {{ Auth::user()->name }}</h3>
                    <p class="text-sm text-gray-600 mt-1">Quản lý danh sách lịch hẹn trong ngày, xác nhận có mặt tại
                        quầy và
                        xử lý các trường hợp quá hạn/vắng mặt.</p>
                </div>
                <a href="{{ route('receptionist.checkin.index') }}"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                    Mở Quầy Tiếp Nhận & Điểm Danh &rarr;
                </a>
            </div>

            <!-- Số liệu vận hành hôm nay -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <a href="{{ route('receptionist.checkin.index') }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-gray-100 hover:border-gray-300 transition">
                    <p class="text-xs font-bold uppercase text-gray-500">Lịch hôm nay ({{ $todayLabel }})</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $summary['total'] ?? 0 }}</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['status' => 'pending']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-amber-200 hover:border-amber-400 transition">
                    <p class="text-xs font-bold uppercase text-amber-700">Chờ Check-in</p>
                    <p class="text-2xl font-extrabold text-amber-800 mt-1">{{ $summary['pending'] ?? 0 }}</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['status' => 'checked_in']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-indigo-200 hover:border-indigo-400 transition">
                    <p class="text-xs font-bold uppercase text-indigo-700">Đã Check-in</p>
                    <p class="text-2xl font-extrabold text-indigo-800 mt-1">{{ $summary['checked_in'] ?? 0 }}</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['status' => 'pending']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-rose-200 hover:border-rose-400 transition">
                    <p class="text-xs font-bold uppercase text-rose-700">Đủ ĐK No-show (&ge;15p)</p>
                    <p class="text-2xl font-extrabold text-rose-800 mt-1">{{ $noShowEligibleCount ?? 0 }}</p>
                </a>
                <a href="{{ route('receptionist.checkin.index', ['tab' => 'affected']) }}"
                    class="bg-white p-4 rounded-xl shadow-xs border border-orange-200 hover:border-orange-400 transition">
                    <p class="text-xs font-bold uppercase text-orange-700">Nghỉ đột xuất chưa gọi</p>
                    <p class="text-2xl font-extrabold text-orange-800 mt-1">{{ $uncontactedLeaveCount ?? 0 }}</p>
                </a>
            </div>

            <!-- Nhiệm vụ Lễ tân theo SC04, SC07 -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="{{ route('receptionist.checkin.index', ['status' => 'pending']) }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-indigo-500 hover:shadow-md transition block group">
                    <div
                        class="w-10 h-10 bg-indigo-100 text-indigo-600 rounded-lg flex items-center justify-center font-bold mb-3 group-hover:scale-105 transition">
                        1</div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-gray-900 group-hover:text-indigo-600 transition">Tiếp Nhận Bệnh Nhân
                            (UC_R02)</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-indigo-50 text-indigo-700">Check-in
                            &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Đối chiếu CCCD/Mã phiếu hẹn, chuyển trạng thái <span
                            class="font-semibold text-blue-600">Pending</span> sang <span
                            class="font-semibold text-indigo-600">Checked-in</span> và phát số thứ tự.</p>
                </a>

                <a href="{{ route('receptionist.checkin.index', ['status' => 'pending']) }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-rose-500 hover:shadow-md transition block group">
                    <div
                        class="w-10 h-10 bg-rose-100 text-rose-600 rounded-lg flex items-center justify-center font-bold mb-3 group-hover:scale-105 transition">
                        2</div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-gray-900 group-hover:text-rose-600 transition">Xử Lý Vắng Mặt (UC_R03)
                        </h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-rose-50 text-rose-700">Kiểm tra
                            &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Kích hoạt quyền đánh dấu <span
                            class="font-semibold text-rose-600">Cancelled (Vắng mặt)</span> khi bệnh nhân trễ quá 15
                        phút so với giờ bắt đầu khám theo quy định SC04.</p>
                </a>

                <a href="{{ route('receptionist.checkin.index', ['tab' => 'affected']) }}"
                    class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 hover:border-amber-500 hover:shadow-md transition block group">
                    <div
                        class="w-10 h-10 bg-amber-100 text-amber-600 rounded-lg flex items-center justify-center font-bold mb-3 group-hover:scale-105 transition">
                        3</div>
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-gray-900 group-hover:text-amber-600 transition">Nghỉ Đột Xuất (UC_R04,
                            LH16)</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-amber-50 text-amber-700">Theo dõi
                            &rarr;</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Theo dõi danh sách các lịch hẹn bị ảnh hưởng khi bác sĩ báo
                        nghỉ đột xuất để hỗ trợ gọi điện liên hệ bệnh nhân.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>