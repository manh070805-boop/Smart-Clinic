@php
    $user = Auth::user();
    $roleLabel = 'Nhân sự y tế';
    $roleBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30';
    $menuGroups = [];

    if ($user->isAdmin()) {
        $roleLabel = 'Quản trị viên';
        $menuGroups = [
            [
                'title' => 'Bảng điều khiển',
                'items' => [
                    [
                        'label' => 'Tổng Quan Hệ Thống',
                        'href' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
                    ],
                ],
            ],
            [
                'title' => 'Quản trị chuyên môn',
                'items' => [
                    [
                        'label' => 'Tài Khoản & Phân Quyền',
                        'href' => route('admin.users.index'),
                        'active' => request()->routeIs('admin.users.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                    ],
                    [
                        'label' => 'Danh Mục Y Tế',
                        'href' => route('admin.catalog.index'),
                        'active' => request()->routeIs('admin.catalog.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>',
                    ],
                    [
                        'label' => 'Lịch Trực & Nghỉ Đột Xuất',
                        'href' => route('admin.schedules.index'),
                        'active' => request()->routeIs('admin.schedules.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                    ],
                    [
                        'label' => 'Nhật Ký Hệ Thống',
                        'href' => route('admin.audit-logs.index'),
                        'active' => request()->routeIs('admin.audit-logs.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
                    ],
                ],
            ],
        ];
    } elseif ($user->isDoctor()) {
        $roleLabel = 'Bác sĩ điều trị';
        $menuGroups = [
            [
                'title' => 'Không gian lâm sàng',
                'items' => [
                    [
                        'label' => 'Bảng Điều Khiển Bác Sĩ',
                        'href' => route('doctor.dashboard'),
                        'active' => request()->routeIs('doctor.dashboard'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
                    ],
                    [
                        'label' => 'Hàng Đợi Khám Bệnh',
                        'href' => route('doctor.queue.index'),
                        'active' => request()->routeIs('doctor.queue.*') && !request()->filled('status'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
                    ],
                ],
            ],
            [
                'title' => 'Bộ lọc nhanh ca khám',
                'items' => [
                    [
                        'label' => 'Bệnh Nhân Chờ Khám',
                        'href' => route('doctor.queue.index', ['status' => 'checked_in']),
                        'active' => request()->routeIs('doctor.queue.*') && request('status') === 'checked_in',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                    ],
                    [
                        'label' => 'Đang Thăm Khám',
                        'href' => route('doctor.queue.index', ['status' => 'in_progress']),
                        'active' => request()->routeIs('doctor.queue.*') && request('status') === 'in_progress',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/>',
                    ],
                    [
                        'label' => 'Ca Đã Hoàn Thành',
                        'href' => route('doctor.queue.index', ['status' => 'completed']),
                        'active' => request()->routeIs('doctor.queue.*') && request('status') === 'completed',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                    ],
                ],
            ],
        ];
    } else {
        $roleLabel = 'Lễ tân tiếp đón';
        $menuGroups = [
            [
                'title' => 'Quầy tiếp đón',
                'items' => [
                    [
                        'label' => 'Bàn Tiếp Đón Lễ Tân',
                        'href' => route('receptionist.dashboard'),
                        'active' => request()->routeIs('receptionist.dashboard'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
                    ],
                    [
                        'label' => 'Check-in & Điểm Danh QR',
                        'href' => route('receptionist.checkin.index'),
                        'active' => request()->routeIs('receptionist.checkin.*') && request('tab') !== 'affected',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>',
                    ],
                    [
                        'label' => 'Hỗ Trợ Nghỉ Đột Xuất',
                        'href' => route('receptionist.checkin.index', ['tab' => 'affected']),
                        'active' => request()->routeIs('receptionist.checkin.*') && request('tab') === 'affected',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
                    ],
                ],
            ],
        ];
    }

    $menuGroups[] = [
        'title' => 'Tài khoản & Hệ thống',
        'items' => [
            [
                'label' => 'Hồ Sơ Cá Nhân',
                'href' => route('profile.edit'),
                'active' => request()->routeIs('profile.*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
            ],
            [
                'label' => 'Trang Chủ Công Khai',
                'href' => url('/'),
                'active' => false,
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
            ],
        ],
    ];

    $flatSearchLinks = collect($menuGroups)->pluck('items')->flatten(1)->values();
@endphp

<div x-data="{
        quickSearch: '',
        quickOpen: false,
        links: @js($flatSearchLinks->map(fn ($item) => ['label' => $item['label'], 'href' => $item['href']]))
    }"
    @keydown.window="if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); $refs.taSearchInput?.focus(); quickOpen = true; }"
    class="min-h-screen bg-slate-50 text-slate-900 dark:bg-gray-950 dark:text-gray-100 xl:flex print:bg-white print:min-h-0">

    <!-- Mobile Backdrop (TailAdmin) -->
    <div x-cloak
        x-show="$store.sidebar.isMobileOpen"
        x-transition.opacity
        @click="$store.sidebar.closeMobile()"
        class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm xl:hidden no-print print:hidden"></div>

    <!-- TailAdmin Fixed Sidebar -->
    <aside
        class="fixed top-0 left-0 z-50 flex h-screen flex-col border-r border-slate-200 bg-white px-4 transition-all duration-300 ease-in-out dark:border-gray-800 dark:bg-gray-900 no-print print:hidden"
        :class="{
            'w-[280px]': $store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen,
            'w-[88px]': !$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen,
            'translate-x-0': $store.sidebar.isMobileOpen,
            '-translate-x-full xl:translate-x-0': !$store.sidebar.isMobileOpen
        }"
        @mouseenter="$store.sidebar.setHovered(true)"
        @mouseleave="$store.sidebar.setHovered(false)">

        <!-- Sidebar Brand Header -->
        <div class="flex h-20 items-center border-b border-slate-100 dark:border-gray-800/80"
            :class="($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen) ? 'justify-between px-2' : 'justify-center'">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <x-application-logo class="h-10 w-10 shrink-0 shadow-sm" />
                <div x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen" x-transition.opacity class="overflow-hidden">
                    <span class="block font-display text-lg font-extrabold tracking-tight text-slate-900 dark:text-white leading-none">Smart Clinic</span>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 mt-1">TailAdmin Workspace</span>
                </div>
            </a>

            <button type="button"
                x-show="$store.sidebar.isMobileOpen"
                @click="$store.sidebar.closeMobile()"
                class="xl:hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-gray-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Sidebar Navigation Groups -->
        <div class="flex-1 overflow-y-auto py-5 no-scrollbar space-y-6">
            @foreach ($menuGroups as $group)
                <div>
                    <div class="mb-2.5 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-gray-500 flex items-center"
                        :class="($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen) ? 'justify-start' : 'justify-center'">
                        <span x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
                            {{ $group['title'] }}
                        </span>
                        <span x-show="!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen" class="tracking-widest">
                            &bull;&bull;&bull;
                        </span>
                    </div>

                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['href'] }}"
                                    title="{{ $item['label'] }}"
                                    class="ta-menu-item group {{ $item['active'] ? 'ta-menu-item-active' : 'ta-menu-item-inactive' }}"
                                    :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'justify-center px-2' : 'justify-start'">
                                    <svg class="h-5 w-5 shrink-0 {{ $item['active'] ? 'ta-menu-icon-active' : 'ta-menu-icon-inactive' }}"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        {!! $item['icon'] !!}
                                    </svg>
                                    <span x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
                                        class="truncate">
                                        {{ $item['label'] }}
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <!-- TailAdmin Bottom Status Widget -->
        <div x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
            class="mb-4 rounded-2xl border border-emerald-200/70 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-4 dark:border-emerald-500/20 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Smart Clinic Vinh</span>
            </div>
            <p class="mt-1 text-xs text-slate-600 dark:text-gray-400">
                Phiên làm việc bảo mật RBAC &bull; {{ now('Asia/Ho_Chi_Minh')->format('d/m/Y') }}
            </p>
        </div>
    </aside>

    <!-- Main Content Column -->
    <div class="flex-1 min-w-0 flex flex-col transition-all duration-300 ease-in-out print:ml-0"
        :class="($store.sidebar.isExpanded || $store.sidebar.isHovered) ? 'xl:ml-[280px]' : 'xl:ml-[88px]'">

        <!-- TailAdmin Sticky Topbar -->
        <header class="sticky top-0 z-30 flex h-20 w-full items-center justify-between border-b border-slate-200 bg-white/95 backdrop-blur-md px-4 sm:px-6 dark:border-gray-800 dark:bg-gray-900/95 no-print print:hidden">
            <div class="flex items-center gap-3 flex-1">
                <!-- Desktop Collapse Button -->
                <button type="button"
                    @click="$store.sidebar.toggleExpanded()"
                    aria-label="Thu gọn hoặc mở rộng thanh bên"
                    class="hidden xl:inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h10M4 18h16"/>
                    </svg>
                </button>

                <!-- Mobile Drawer Button -->
                <button type="button"
                    @click="$store.sidebar.toggleMobileOpen()"
                    aria-label="Mở menu điều hướng"
                    class="xl:hidden inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:border-gray-800 dark:text-gray-300 transition">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- TailAdmin Command Search Bar -->
                <div class="relative hidden md:block w-full max-w-md" @click.away="quickOpen = false">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input x-ref="taSearchInput"
                            x-model="quickSearch"
                            @focus="quickOpen = true"
                            type="text"
                            placeholder="Tìm nhanh chức năng trong phân hệ..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pl-10 pr-14 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-emerald-500 dark:border-gray-800 dark:bg-gray-800/70 dark:text-gray-100" />
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center">
                            <kbd class="rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-semibold text-slate-400 dark:border-gray-700 dark:bg-gray-800">⌘K</kbd>
                        </span>
                    </div>

                    <div x-cloak
                        x-show="quickOpen"
                        class="absolute left-0 right-0 mt-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg dark:border-gray-800 dark:bg-gray-900">
                        <template x-for="item in links.filter(i => i.label.toLowerCase().includes(quickSearch.toLowerCase()))" :key="item.href">
                            <a :href="item.href"
                                class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 dark:text-gray-200 dark:hover:bg-gray-800">
                                <span x-text="item.label"></span>
                                <span class="text-xs text-emerald-600">&rarr;</span>
                            </a>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Right Topbar Controls -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold {{ $roleBadgeClass }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ $roleLabel }}
                </span>

                <!-- Notification Bell -->
                <x-notification-bell />

                <!-- Dark/Light Theme Button (TailAdmin) -->
                <button type="button"
                    @click="$store.theme.toggle()"
                    title="Chuyển giao diện Sáng / Tối"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                    <svg x-cloak x-show="$store.theme.theme === 'dark'" class="h-5 w-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg x-show="$store.theme.theme !== 'dark'" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                <!-- TailAdmin User Profile Dropdown -->
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 transition">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-700 text-xs font-bold uppercase text-white shadow-sm">
                                {{ mb_substr($user->name, 0, 1) }}
                            </span>
                            <span class="hidden lg:block max-w-[150px] truncate text-start">
                                <span class="block text-xs font-bold leading-tight">{{ $user->name }}</span>
                                <span class="block text-[11px] text-slate-400 font-normal truncate">{{ $user->email }}</span>
                            </span>
                            <svg class="h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2.5 border-b border-slate-100">
                            <p class="text-xs font-bold text-emerald-700">{{ $roleLabel }}</p>
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ $user->email }}</p>
                        </div>
                        <x-dropdown-link :href="route('profile.edit')">
                            Hồ sơ tài khoản
                        </x-dropdown-link>
                        <x-dropdown-link :href="url('/')">
                            Xem Trang chủ Medilab
                        </x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();"
                                class="text-rose-600 hover:text-rose-700">
                                Đăng xuất
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>
        </header>

        <!-- Main Workspace Container -->
        <div class="mx-auto w-full max-w-screen-2xl flex-1 p-4 md:p-6 space-y-6">
            @isset($header)
                <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 no-print print:hidden">
                    {{ $header }}
                </div>
            @endisset

            <main class="tailadmin-canvas">
                {{ $slot }}
            </main>
        </div>
    </div>
</div>
