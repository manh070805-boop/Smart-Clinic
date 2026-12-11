<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-xl sm:text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                </span>
                Nhật Ký Thay Đổi Toàn Hệ Thống (Audit Logs)
            </h2>
            <a href="{{ route('admin.dashboard') }}"
                class="px-4 py-2 bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 text-sm font-semibold rounded-xl transition">
                &larr; Trang Quản Trị
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}"
                class="bg-white p-5 rounded-2xl shadow-theme-xs border border-slate-200/80 grid grid-cols-1 md:grid-cols-4 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Tìm nội dung, người thao tác..."
                    class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                <select name="action" class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Tất cả hành động</option>
                    @foreach ($actionLabels as $code => $label)
                        <option value="{{ $code }}" @selected($selectedAction === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $selectedDate }}" class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                        Lọc nhật ký
                    </button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition">
                        Đặt lại
                    </a>
                </div>
            </form>

            <div class="bg-white rounded-2xl shadow-theme-xs border border-slate-200/80 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Thời gian</th>
                            <th class="px-4 py-3 text-left">Người thao tác</th>
                            <th class="px-4 py-3 text-left">Hành động</th>
                            <th class="px-4 py-3 text-left">Đối tượng & Chi tiết</th>
                            <th class="px-4 py-3 text-left">Thay đổi (Trước &rarr; Sau)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-600">
                                    <div class="font-semibold text-gray-900">{{ $log->created_at?->format('d/m/Y H:i:s') }}</div>
                                    @if ($log->ip_address)
                                        <div class="text-[11px] text-gray-400">IP: {{ $log->ip_address }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-semibold text-gray-900">{{ $log->actor?->name ?? 'Hệ thống' }}</div>
                                    <div class="text-xs text-gray-500">{{ $log->actor?->role?->role_name ?? 'system' }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                        {{ $log->action_label }}
                                    </span>
                                    <div class="text-[11px] font-mono text-gray-400 mt-1">{{ $log->action }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-mono font-bold text-gray-700">
                                        {{ $log->target_type }}#{{ $log->target_id ?? '—' }}
                                    </div>
                                    @if ($log->note)
                                        <div class="text-xs text-gray-600 mt-0.5">{{ $log->note }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs max-w-sm">
                                    @php($oldRows = \App\Models\AuditLog::formatValues($log->old_values))
                                    @php($newRows = \App\Models\AuditLog::formatValues($log->new_values))
                                    <div class="space-y-2">
                                        @if (! empty($oldRows))
                                            <div class="p-2 rounded-lg bg-rose-50 border border-rose-100 text-rose-800 space-y-0.5">
                                                <div class="text-[10px] font-bold uppercase tracking-wide text-rose-600">Trước</div>
                                                @foreach ($oldRows as $row)
                                                    <div class="break-words">
                                                        <span class="font-semibold">{{ $row['label'] }}:</span>
                                                        <span>{{ $row['value'] }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if (! empty($newRows))
                                            <div class="p-2 rounded-lg bg-emerald-50 border border-emerald-100 text-emerald-800 space-y-0.5">
                                                <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-600">Sau</div>
                                                @foreach ($newRows as $row)
                                                    <div class="break-words">
                                                        <span class="font-semibold">{{ $row['label'] }}:</span>
                                                        <span>{{ $row['value'] }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if (empty($oldRows) && empty($newRows))
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-gray-500">Chưa có bản ghi nhật ký nào phù hợp.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $logs->links() }}</div>
        </div>
    </div>
</x-app-layout>
