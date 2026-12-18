<x-guest-layout>
    <div class="mb-6">
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
            Khôi Phục Mật Khẩu
        </span>
        <h2 class="font-display text-2xl font-extrabold text-slate-900 mt-3">Quên mật khẩu?</h2>
        <p class="text-sm text-slate-500 mt-1">
            Nhập địa chỉ email tài khoản của bạn, hệ thống sẽ gửi liên kết đặt lại mật khẩu mới qua email.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email tài khoản')" class="text-slate-700 font-semibold" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" placeholder="name@smartclinic.vn" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full py-3 text-sm">
                Gửi liên kết đặt lại mật khẩu
            </x-primary-button>
        </div>

        <p class="text-center text-sm text-slate-600 pt-3 border-t border-slate-100">
            Nhớ lại mật khẩu?
            <a href="{{ route('login') }}" class="font-bold text-emerald-600 hover:text-emerald-700">
                Quay lại đăng nhập
            </a>
        </p>
    </form>
</x-guest-layout>
