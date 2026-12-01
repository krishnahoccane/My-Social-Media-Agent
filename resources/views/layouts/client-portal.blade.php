<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Client Content Review Portal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(!empty($themeCss))
        <style>{!! $themeCss !!}</style>
    @endif
</head>
<body class="min-h-screen bg-ink-950 text-ink-100 font-sans antialiased">
    <header class="border-b hairline bg-ink-900/80 backdrop-blur">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                @if(!empty($organization?->logo_url))
                    <img src="{{ $organization->logo_url }}" alt="{{ $organization->name }}" class="h-8 w-auto rounded">
                @endif
                <div>
                    <div class="text-sm font-semibold text-white">{{ $organization?->name ?? 'Client Review Portal' }}</div>
                    <div class="text-xs text-ink-400">External Content Review & Approval</div>
                </div>
            </div>
            <span class="badge badge-volt">Secure Guest Session</span>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
        @if(session('toast'))
            <div class="mb-6"><x-notice tone="volt" title="Success">{{ session('toast') }}</x-notice></div>
        @endif
        @if(session('error'))
            <div class="mb-6"><x-notice tone="danger" title="Error">{{ session('error') }}</x-notice></div>
        @endif

        @yield('content')
    </main>
</body>
</html>
