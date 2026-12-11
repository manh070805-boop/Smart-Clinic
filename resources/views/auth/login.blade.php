<x-guest-layout>
    <div class="mb-6">
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
            Cổng Đăng Nhập Smart Clinic
        </span>
        <h2 class="font-display text-2xl font-extrabold text-slate-900 mt-3">Chào mừng bạn quay trở lại</h2>
        <p class="text-sm text-slate-500 mt-1">Đăng nhập để đặt lịch khám, tra cứu phiếu hẹn QR hoặc vào không gian làm việc.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email tài khoản')" class="text-slate-700 font-semibold" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" placeholder="name@smartclinic.vn" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Mật khẩu')" class="text-slate-700 font-semibold" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-emerald-600 hover:text-emerald-700" href="{{ route('password.request') }}">
                        Quên mật khẩu?
                    </a>
                @endif
            </div>

            <x-text-input id="password" class="block mt-1.5 w-full"
                            type="password"
                            name="password"
                            placeholder="••••••••"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-emerald-600 shadow-xs focus:ring-emerald-500" name="remember">
                <span class="ms-2 text-sm text-slate-600">Ghi nhớ đăng nhập</span>
            </label>
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full py-3 text-sm">
                Đăng nhập hệ thống
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <p class="text-center text-sm text-slate-600 pt-3 border-t border-slate-100">
                Chưa có tài khoản bệnh nhân?
                <a href="{{ route('register') }}" class="font-bold text-emerald-600 hover:text-emerald-700">
                    Đăng ký ngay
                </a>
            </p>
        @endif
    </form>
</x-guest-layout>
