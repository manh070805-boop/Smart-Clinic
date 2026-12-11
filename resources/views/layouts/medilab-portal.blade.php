<div class="min-h-screen flex flex-col bg-slate-50/80 print:bg-white print:min-h-0">
    <!-- Medilab Topbar (Patient Portal) -->
    <div class="bg-gradient-to-r from-emerald-950 via-emerald-800 to-emerald-600 text-emerald-50 text-xs py-2 no-print print:hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-4 sm:gap-6">
                <a href="mailto:cskh@smartclinic.vn" class="inline-flex items-center gap-1.5 hover:text-white transition">
                    <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <span>cskh@smartclinic.vn</span>
                </a>
                <span class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                    <span>Hotline: 1900 6868</span>
                </span>
            </div>
            <div class="hidden sm:flex items-center gap-2 text-emerald-100 font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                <span>Smart Clinic Vinh &bull; Cổng Dịch Vụ Bệnh Nhân Trực Tuyến</span>
            </div>
        </div>
    </div>

    <!-- Medilab Sticky Header -->
    <nav x-data="{ open: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-emerald-100 shadow-sm no-print print:hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3 h-20">
                <div class="flex items-center gap-4 xl:gap-6 min-w-0">
                    <!-- Brand Logo -->
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0 group">
                        <x-application-logo class="h-10 w-10 shadow-sm group-hover:scale-105 transition-transform" />
                        <div class="whitespace-nowrap">
                            <span class="block font-display text-lg xl:text-xl font-extrabold text-emerald-950 leading-none">Smart Clinic</span>
                            <span class="block text-[10px] font-semibold text-emerald-600 tracking-wide mt-0.5">PATIENT PORTAL</span>
                        </div>
                    </a>

                    <!-- Medilab Style Pill Nav -->
                    <div class="hidden lg:flex items-center gap-1">
                        <x-nav-link :href="url('/')" :active="false">
                            Trang chủ
                        </x-nav-link>
                        <x-nav-link :href="route('patient.dashboard')" :active="request()->routeIs('patient.dashboard')">
                            Tổng quan
                        </x-nav-link>
                        <x-nav-link :href="route('patient.booking')" :active="request()->routeIs('patient.booking*')">
                            Đặt lịch khám
                        </x-nav-link>
                        <x-nav-link :href="route('patient.appointments.index')" :active="request()->routeIs('patient.appointments.*')">
                            Lịch hẹn của tôi
                        </x-nav-link>
                        <x-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                            Hồ sơ CCCD
                        </x-nav-link>
                    </div>
                </div>

                <!-- Right Actions: CTA + Notification Bell + User Dropdown -->
                <div class="hidden lg:flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('patient.booking') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-bold shadow-sm shadow-emerald-600/20 whitespace-nowrap shrink-0 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Đặt lịch ngay</span>
                    </a>

                    <x-notification-bell />

                    <x-dropdown align="right" width="56">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-full border border-slate-200 bg-slate-50/80 hover:bg-emerald-50/60 hover:border-emerald-200 text-sm font-semibold text-slate-700 whitespace-nowrap shrink-0 transition">
                                <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center uppercase shrink-0">
                                    {{ mb_substr(Auth::user()->name, 0, 1) }}
                                </span>
                                <span class="max-w-[120px] xl:max-w-[150px] truncate">{{ Auth::user()->name }}</span>
                                <svg class="h-4 w-4 text-slate-400 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Bệnh nhân</p>
                                <p class="text-xs text-slate-500 truncate mt-0.5">{{ Auth::user()->email }}</p>
                            </div>
                            <x-dropdown-link :href="route('profile.edit')">
                                Hồ sơ cá nhân &amp; CCCD
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('patient.appointments.index')">
                                Quản lý lịch hẹn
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

                <!-- Mobile Notification + Hamburger -->
                <div class="-me-2 flex items-center gap-2 lg:hidden">
                    <x-notification-bell />
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2.5 rounded-xl text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 focus:outline-none transition">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden border-t border-emerald-100 bg-white">
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link :href="url('/')" :active="false">Trang chủ</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('patient.dashboard')" :active="request()->routeIs('patient.dashboard')">Tổng quan</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('patient.booking')" :active="request()->routeIs('patient.booking*')">Đặt lịch khám</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('patient.appointments.index')" :active="request()->routeIs('patient.appointments.*')">Lịch hẹn của tôi</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">Hồ sơ CCCD</x-responsive-nav-link>
            </div>
            <div class="pt-3 pb-4 border-t border-slate-100 px-4 space-y-2">
                <div>
                    <div class="font-bold text-sm text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-slate-500">{{ Auth::user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-start text-sm font-semibold text-rose-600 py-1.5">
                        Đăng xuất
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Medilab Page Title Banner -->
    @isset($header)
        <header class="bg-gradient-to-r from-emerald-50/90 via-white to-teal-50/70 border-b border-emerald-100/80 no-print print:hidden">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                {{ $header }}
            </div>
        </header>
    @endisset

    <!-- Main Patient Content -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Medilab Compact Clinical Footer -->
    <footer class="bg-white border-t border-slate-200/80 mt-12 py-6 no-print print:hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <x-application-logo class="w-6 h-6" />
                <span class="font-semibold text-slate-700">Smart Clinic Vinh</span>
                <span>&bull; Hệ thống Đặt lịch &amp; Định hướng Chuyên khoa Thông minh</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ url('/') }}" class="hover:text-emerald-700 font-medium">Trang chủ</a>
                <a href="{{ route('patient.booking') }}" class="hover:text-emerald-700 font-medium">Đặt lịch khám</a>
                <span>Hotline: <strong class="text-emerald-700">1900 6868</strong></span>
            </div>
        </div>
    </footer>
</div>
