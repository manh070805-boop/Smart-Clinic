<x-guest-layout>
    <div class="mb-6">
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
            Thiết Lập Mật Khẩu Mới
        </span>
        <h2 class="font-display text-2xl font-extrabold text-slate-900 mt-3">Đặt lại mật khẩu</h2>
        <p class="text-sm text-slate-500 mt-1">
            Nhập mật khẩu mới cho tài khoản Smart Clinic của bạn rồi đăng nhập lại hệ thống.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email tài khoản')" class="text-slate-700 font-semibold" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Mật khẩu mới')" class="text-slate-700 font-semibold" />
            <x-text-input id="password" class="block mt-1.5 w-full" type="password" name="password" placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Xác nhận mật khẩu mới')" class="text-slate-700 font-semibold" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full"
                                type="password"
                                name="password_confirmation" placeholder="Nhập lại mật khẩu mới" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full py-3 text-sm">
                Xác nhận đặt lại mật khẩu
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
