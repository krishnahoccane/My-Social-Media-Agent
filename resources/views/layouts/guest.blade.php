@php
$themeService = app(\App\Services\Theme\WhiteLabelThemeService::class);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') — {{ config('app.name', 'SocialAI') }}</title>
    <link rel="stylesheet" href="{{ $themeService->bunnyFontsUrl() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $themeService->themeCss() !!}</style>
    @livewireStyles
</head>
<body class="relative flex min-h-screen items-center justify-center bg-ink-950 px-4 py-12 text-ink-200 antialiased">
    <div class="noise-overlay" aria-hidden="true"></div>
    <div
        class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-96 opacity-60 blur-3xl"
        style="background: radial-gradient(50% 80% at 50% 0%, color-mix(in oklab, var(--color-volt-500) 28%, transparent), transparent 70%);"
        aria-hidden="true"
    ></div>

    <div class="w-full @yield('container_width', 'max-w-md')">
        <div class="mb-6 flex flex-col items-center text-center">
            <x-logo name="SocialAI" />
            <p class="mt-2 text-xs text-ink-400">Multi-brand AI social media management</p>
        </div>

        <div class="card card-pad">
            @yield('content')
        </div>
    </div>

    <x-toast />
    @livewireScripts
</body>
</html>
