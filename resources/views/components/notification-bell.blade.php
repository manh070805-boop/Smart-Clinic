@php
    $bellUser = Auth::user();
    $bellUnreadCount = $bellUser ? $bellUser->unreadNotifications()->count() : 0;
    $bellItems = $bellUser ? $bellUser->notifications()->latest()->limit(8)->get() : collect();
@endphp

@if ($bellUser)
    <div class="relative" x-data="{ bellOpen: false }" @click.away="bellOpen = false" @keydown.escape.window="bellOpen = false">
        <button type="button"
            @click="bellOpen = !bellOpen"
            aria-label="Mở hộp thông báo"
            title="Thông báo ({{ $bellUnreadCount }} chưa đọc)"
            class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            @if ($bellUnreadCount > 0)
                <span class="absolute -top-1 -right-1 inline-flex min-w-[20px] h-5 items-center justify-center rounded-full bg-rose-600 px-1.5 text-[10px] font-extrabold text-white shadow-sm ring-2 ring-white dark:ring-gray-900">
                    {{ $bellUnreadCount > 9 ? '9+' : $bellUnreadCount }}
                </span>
            @endif
        </button>

        <div x-cloak
            x-show="bellOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-xl z-50 overflow-hidden dark:border-gray-800 dark:bg-gray-900">
            <div class="px-4 py-3 border-b border-slate-100 dark:border-gray-800 flex items-center justify-between gap-2 bg-slate-50/70 dark:bg-gray-800/60">
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white">Thông báo</h4>
                    @if ($bellUnreadCount > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 whitespace-nowrap">
                            {{ $bellUnreadCount }} mới
                        </span>
                    @endif
                </div>
                @if ($bellUnreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 hover:underline whitespace-nowrap">
                            Đánh dấu tất cả đã đọc
                        </button>
                    </form>
                @endif
            </div>

            <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 dark:divide-gray-800">
                @forelse ($bellItems as $item)
                    @php
                        $level = $item->data['level'] ?? 'info';
                        $dotClass = match ($level) {
                            'success' => 'bg-emerald-500',
                            'danger' => 'bg-rose-500',
                            'warning' => 'bg-amber-500',
                            default => 'bg-indigo-500',
                        };
                        $isUnread = $item->read_at === null;
                    @endphp
                    <form method="POST" action="{{ route('notifications.read', $item->id) }}">
                        @csrf
                        <button type="submit"
                            @class([
                                'w-full text-left px-4 py-3 hover:bg-slate-50 dark:hover:bg-gray-800/80 transition flex items-start gap-3',
                                'bg-emerald-50/40 dark:bg-emerald-950/20' => $isUnread,
                            ])>
                            <span class="mt-1.5 h-2.5 w-2.5 rounded-full shrink-0 {{ $isUnread ? $dotClass : 'bg-slate-300 dark:bg-gray-600' }}"></span>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <p @class([
                                    'text-xs leading-snug',
                                    'font-bold text-slate-900 dark:text-white' => $isUnread,
                                    'font-semibold text-slate-600 dark:text-gray-300' => ! $isUnread,
                                ])>
                                    {{ $item->data['title'] ?? 'Thông báo hệ thống' }}
                                </p>
                                <p class="text-xs text-slate-600 dark:text-gray-400 line-clamp-2">
                                    {{ $item->data['message'] ?? '' }}
                                </p>
                                <p class="text-[11px] text-slate-400 dark:text-gray-500">
                                    {{ $item->created_at?->diffForHumans() }}
                                </p>
                            </div>
                        </button>
                    </form>
                @empty
                    <div class="px-4 py-8 text-center text-xs text-slate-500 dark:text-gray-400">
                        Bạn chưa có thông báo nào.
                    </div>
                @endforelse
            </div>

            <div class="px-4 py-2.5 border-t border-slate-100 dark:border-gray-800 bg-slate-50/70 dark:bg-gray-800/60 text-center">
                <a href="{{ route('notifications.index') }}"
                    class="text-xs font-bold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">
                    Xem tất cả thông báo &rarr;
                </a>
            </div>
        </div>
    </div>
@endif
