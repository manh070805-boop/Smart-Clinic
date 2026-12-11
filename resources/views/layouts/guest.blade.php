<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Smart Clinic') }} — Cổng Xác Thực</title>
        <link href="{{ asset('medilab/img/favicon.png') }}" rel="icon">

        <!-- Google Fonts: Be Vietnam Pro & Outfit -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-50">
        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <!-- Cột Trái: Hình ảnh Medilab & Thông điệp Y tế Thông minh -->
            <div class="hidden lg:flex lg:col-span-6 relative overflow-hidden bg-emerald-950 text-white p-12 flex-col justify-between">
                <img src="{{ asset('medilab/img/hero-bg.jpg') }}" alt="Smart Clinic"
                    class="absolute inset-0 w-full h-full object-cover opacity-25 mix-blend-luminosity">
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/95 via-emerald-900/90 to-teal-900/85"></div>

                <div class="relative z-10 flex items-center justify-between">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-3 group">
                        <x-application-logo class="w-11 h-11 shadow-lg" />
                        <div>
                            <span class="block font-display text-2xl font-extrabold tracking-tight text-white">Smart Clinic</span>
                            <span class="block text-xs font-semibold uppercase tracking-widest text-emerald-300">Y Tế Thông Minh &bull; AI Triage</span>
                        </div>
                    </a>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-200 hover:text-white bg-white/10 hover:bg-white/15 px-3.5 py-2 rounded-full transition">
                        &larr; Trang chủ
                    </a>
                </div>

                <div class="relative z-10 max-w-lg space-y-6 my-auto py-10">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Nền tảng Đặt lịch &amp; Quản trị Phòng khám Chuẩn hóa
                    </span>
                    <h1 class="font-display text-4xl font-extrabold leading-tight text-white">
                        Đặt lịch khám nhanh chóng, đúng chuyên khoa ngay từ lần đầu.
                    </h1>
                    <p class="text-emerald-100/85 text-base leading-relaxed">
                        Tích hợp trợ lý AI phân tích triệu chứng tự nhiên, cấp phiếu hẹn điện tử kèm mã QR và quản lý luồng khám bệnh minh bạch cho Bệnh nhân, Lễ tân, Bác sĩ và Quản trị viên.
                    </p>

                    <div class="grid grid-cols-3 gap-3 pt-2">
                        <div class="rounded-2xl bg-white/10 backdrop-blur-sm border border-white/10 p-3.5">
                            <p class="font-display text-xl font-bold text-emerald-300">AI Triage</p>
                            <p class="text-xs text-emerald-100/80 mt-0.5">Gợi ý chuyên khoa</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 backdrop-blur-sm border border-white/10 p-3.5">
                            <p class="font-display text-xl font-bold text-emerald-300">QR Check-in</p>
                            <p class="text-xs text-emerald-100/80 mt-0.5">Tiếp đón 1 chạm</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 backdrop-blur-sm border border-white/10 p-3.5">
                            <p class="font-display text-xl font-bold text-emerald-300">An toàn</p>
                            <p class="text-xs text-emerald-100/80 mt-0.5">Phân quyền RBAC</p>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 flex items-center justify-between text-xs text-emerald-200/75 border-t border-white/10 pt-6">
                    <span>Smart Clinic Vinh &bull; Nghệ An</span>
                    <span>Hotline hỗ trợ: 1900 6868</span>
                </div>
            </div>

            <!-- Cột Phải: Form Xác thực -->
            <div class="lg:col-span-6 flex flex-col justify-center items-center px-4 py-10 sm:px-8 bg-gradient-to-b from-emerald-50/50 via-slate-50 to-white">
                <div class="w-full max-w-md">
                    <div class="flex items-center justify-between lg:hidden mb-8">
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                            <x-application-logo class="w-10 h-10" />
                            <span class="font-display text-xl font-extrabold text-emerald-950">Smart Clinic</span>
                        </a>
                        <a href="{{ url('/') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 bg-emerald-50 px-3 py-1.5 rounded-full">
                            &larr; Trang chủ
                        </a>
                    </div>

                    <div class="bg-white px-7 py-8 shadow-xl shadow-emerald-950/5 border border-slate-200/80 rounded-3xl">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
