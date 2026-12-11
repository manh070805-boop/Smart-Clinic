<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display font-extrabold text-2xl text-gray-800 leading-tight flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-11 h-11 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-2xl shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </span>
                <span>Hồ Sơ Cá Nhân &amp; Định Danh Y Tế</span>
            </h2>
            <a href="{{ route('dashboard') }}"
                class="px-4 py-2 bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border border-slate-200 text-sm font-semibold rounded-xl transition whitespace-nowrap">
                &larr; Quay lại
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('warning'))
                <div class="p-4 sm:p-5 bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl shadow-sm">
                    <div class="flex items-start gap-3">
                        <svg class="w-6 h-6 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <div>
                            <h4 class="font-bold">Yêu cầu bổ sung thông tin hồ sơ</h4>
                            <p class="text-sm mt-0.5">{{ session('warning') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-7 p-6 sm:p-8 bg-white shadow-sm rounded-2xl border border-slate-200/80">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="lg:col-span-5 space-y-6">
                    <div class="p-6 sm:p-8 bg-white shadow-sm rounded-2xl border border-slate-200/80">
                        @include('profile.partials.update-password-form')
                    </div>

                    <div class="p-6 sm:p-8 bg-white shadow-sm rounded-2xl border border-rose-100">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
