<x-guest-layout>
    <div class="mb-6">
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
            Dành Cho Bệnh Nhân Mới
        </span>
        <h2 class="font-display text-2xl font-extrabold text-slate-900 mt-3">Tạo tài khoản đặt lịch khám</h2>
        <p class="text-sm text-slate-500 mt-1">Đăng ký nhanh để sử dụng trợ lý AI gợi ý chuyên khoa và đặt lịch trực tuyến.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Họ và tên đầy đủ')" class="text-slate-700 font-semibold" />
            <x-text-input id="name" class="block mt-1.5 w-full" type="text" name="name" :value="old('name')" placeholder="Nguyễn Văn A" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Địa chỉ Email')" class="text-slate-700 font-semibold" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" placeholder="benhnhan@example.com" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Mật khẩu')" class="text-slate-700 font-semibold" />
            <x-text-input id="password" class="block mt-1.5 w-full"
                            type="password"
                            name="password"
                            placeholder="Tối thiểu 8 ký tự"
                            required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Xác nhận mật khẩu')" class="text-slate-700 font-semibold" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full"
                            type="password"
                            name="password_confirmation"
                            placeholder="Nhập lại mật khẩu"
                            required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full py-3 text-sm">
                Hoàn tất đăng ký
            </x-primary-button>
        </div>

        <p class="text-center text-sm text-slate-600 pt-3 border-t border-slate-100">
            Đã có tài khoản?
            <a href="{{ route('login') }}" class="font-bold text-emerald-600 hover:text-emerald-700">
                Đăng nhập tại đây
            </a>
        </p>
    </form>
</x-guest-layout>
