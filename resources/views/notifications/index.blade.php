<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
                <span class="inline-block p-2 bg-emerald-100 text-emerald-700 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </span>
                Trung Tâm Thông Báo
            </h2>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap">
                        ✓ Đánh dấu tất cả đã đọc ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden divide-y divide-gray-100">
                @forelse ($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                        $level = $notification->data['level'] ?? 'info';
                        $badgeClasses = match ($level) {
                            'success' => 'bg-emerald-100 text-emerald-800',
                            'danger' => 'bg-rose-100 text-rose-800',
                            'warning' => 'bg-amber-100 text-amber-800',
                            default => 'bg-indigo-100 text-indigo-800',
                        };
                    @endphp
                    <div @class([
                        'p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition',
                        'bg-emerald-50/40' => $isUnread,
                    ])>
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap {{ $badgeClasses }}">
                                    {{ $isUnread ? 'Chưa đọc' : 'Đã đọc' }}
                                </span>
                                <h3 class="text-sm font-bold text-gray-900">
                                    {{ $notification->data['title'] ?? 'Thông báo hệ thống' }}
                                </h3>
                            </div>
                            <p class="text-sm text-gray-600">
                                {{ $notification->data['message'] ?? '' }}
                            </p>
                            <p class="text-xs text-gray-400">
                                {{ $notification->created_at?->format('H:i d/m/Y') }} ({{ $notification->created_at?->diffForHumans() }})
                            </p>
                        </div>

                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="shrink-0">
                            @csrf
                            <button type="submit"
                                class="px-3.5 py-2 bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-xl transition whitespace-nowrap">
                                Xem chi tiết &rarr;
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-12 text-center text-sm text-gray-500">
                        Hiện bạn chưa có thông báo nào trong hệ thống.
                    </div>
                @endforelse
            </div>

            <div>{{ $notifications->links() }}</div>
        </div>
    </div>
</x-app-layout>
