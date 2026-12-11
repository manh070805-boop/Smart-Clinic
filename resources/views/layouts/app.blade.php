<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Smart Clinic') }} — Hệ Thống Y Tế Thông Minh</title>
        <link href="{{ asset('medilab/img/favicon.png') }}" rel="icon">

        <!-- Google Fonts: Be Vietnam Pro & Outfit -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

        @if (Auth::check() && !Auth::user()->isPatient())
            <script>
                (function () {
                    if (localStorage.getItem('sc_theme') === 'dark') {
                        document.documentElement.classList.add('dark');
                    }
                })();
            </script>
        @endif

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-900 bg-slate-50">
        @if (Auth::check() && Auth::user()->isPatient())
            @include('layouts.medilab-portal')
        @else
            @include('layouts.tailadmin')
        @endif
    </body>
</html>
