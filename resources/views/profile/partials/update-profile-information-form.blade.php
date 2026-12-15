<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Thông Tin Hồ Sơ Cá Nhân') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Cập nhật thông tin định danh và tài khoản để phục vụ tạo phiếu hẹn và theo dõi hồ sơ khám bệnh.') }}
        </p>

        @if ($errors->has('phone'))
            <div role="alert" class="mt-4 p-4 bg-rose-50 border border-rose-300 text-rose-900 rounded-xl flex items-start gap-3 text-sm">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    <span class="font-bold text-rose-800">Không thể cập nhật số điện thoại</span>
                    <p class="text-xs text-rose-700 mt-0.5">{{ $errors->first('phone') }} Thông tin vừa nhập chưa được lưu.</p>
                </div>
            </div>
        @elseif ($errors->any())
            <div role="alert" class="mt-4 p-4 bg-rose-50 border border-rose-300 text-rose-900 rounded-xl flex items-start gap-3 text-sm">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    <span class="font-bold text-rose-800">Không thể lưu thay đổi hồ sơ</span>
                    <p class="text-xs text-rose-700 mt-0.5">{{ $errors->first() }} Vui lòng kiểm tra lại thông tin đã nhập.</p>
                </div>
            </div>
        @elseif ($user->hasCompleteBookingProfile())
            <div class="mt-4 p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-3 text-emerald-900 text-sm">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1,1 0 00-1.414-1.414L9 10.586 7.707 9.293a1,1 0 00-1.414 1.414l2 2a1,1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <div>
                    <span class="font-bold text-emerald-800">Hồ sơ đã đạt chuẩn đặt lịch:</span>
                    <p class="text-xs text-emerald-700 mt-0.5">Đã xác thực CCCD ({{ $user->cccd }}), Số điện thoại ({{ $user->phone }}) và Ngày sinh ({{ $user->dob?->format('d/m/Y') }}).</p>
                </div>
            </div>
        @else
            <div class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-start gap-3 text-amber-900 text-sm">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                <div>
                    <span class="font-bold text-amber-800">Chưa đủ điều kiện đặt lịch khám:</span>
                    <p class="text-xs text-amber-700 mt-0.5">Bạn bắt buộc phải bổ sung <strong>Số CCCD</strong>, <strong>Số điện thoại</strong> và <strong>Ngày sinh</strong> trước khi đăng ký khám trực tuyến.</p>
                </div>
            </div>
        @endif
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <!-- Họ và tên -->
        <div>
            <x-input-label for="name" :value="__('Họ và tên')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <!-- Email -->
        <div>
            <x-input-label for="email" :value="__('Địa chỉ Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Căn cước công dân (CCCD) -->
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="cccd" :value="__('Số Căn cước công dân (CCCD)')" />
                <span class="text-xs text-rose-500 font-semibold">* Bắt buộc để đặt lịch</span>
            </div>
            <x-text-input id="cccd" name="cccd" type="text" maxlength="12" class="mt-1 block w-full font-mono tracking-wider" :value="old('cccd', $user->cccd)" placeholder="Ví dụ: 038090001234 (12 chữ số)" autocomplete="off" />
            <x-input-error class="mt-2" :messages="$errors->get('cccd')" />
        </div>

        <!-- Số điện thoại -->
        <div>
            <x-input-label for="phone" :value="__('Số điện thoại liên hệ')" />
            <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full font-mono {{ $errors->has('phone') ? '!border-rose-500 focus:!border-rose-500 focus:!ring-rose-500' : '' }}" :value="old('phone', $user->phone)" placeholder="Ví dụ: 0912345678" autocomplete="tel" :aria-invalid="$errors->has('phone') ? 'true' : 'false'" />
            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
        </div>

        <!-- Ngày sinh -->
        <div>
            <x-input-label for="dob" :value="__('Ngày sinh')" />
            <x-text-input id="dob" name="dob" type="date" class="mt-1 block w-full" :value="old('dob', $user->dob?->format('Y-m-d'))" max="{{ date('Y-m-d') }}" />
            <x-input-error class="mt-2" :messages="$errors->get('dob')" />
        </div>

        <div class="flex items-center gap-4 pt-2">
            <x-primary-button>{{ __('Lưu Thay Đổi') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-sm font-semibold text-emerald-600 flex items-center gap-1"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ __('Đã cập nhật thông tin thành công.') }}
                </p>
            @endif
        </div>
    </form>
</section>
