@php
$themeService = app(\App\Services\Theme\WhiteLabelThemeService::class);
$themeSettings = $themeService->resolveSettings($navCurrentOrganization ?? null);
$viewerTz = $navCurrentBrand?->timezone ?? $navCurrentOrganization?->timezone ?? 'UTC';
$isAdminArea = request()->routeIs('organizations.*', 'ai.settings', 'brands.*');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Overview') — {{ config('app.name', 'SocialAI') }}</title>
    @if ($themeSettings['favicon_url'])
        <link rel="icon" href="{{ $themeSettings['favicon_url'] }}">
    @endif
    <link rel="stylesheet" href="{{ $themeService->bunnyFontsUrl($navCurrentOrganization ?? null) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $themeService->themeCss($navCurrentOrganization ?? null) !!}</style>
    @livewireStyles
</head>
<body class="bg-ink-950 text-ink-200 antialiased">
<div class="noise-overlay" aria-hidden="true"></div>

<div x-data="{ sidebarOpen: false }" class="relative min-h-screen">
    {{-- Mobile Backdrop --}}
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Fixed 264px Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 flex w-[264px] flex-col border-r hairline bg-ink-950/95 backdrop-blur-xl transition-transform duration-300"
    >
        <div class="flex h-16 items-center justify-between border-b hairline px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <x-logo :logoUrl="$themeSettings['logo_url']" :name="$navCurrentOrganization?->name ?? 'SocialAI'" />
            </a>
            <div class="flex items-center gap-1.5">
                @if (auth()->user()?->isSuperAdmin())
                    <span class="badge badge-flare">admin</span>
                @endif
                <button type="button" @click="sidebarOpen = false" class="btn btn-ghost btn-sm !p-1.5 lg:hidden" aria-label="Close navigation">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </div>

        {{-- Organization & Brand Context Switchers --}}
        @if (isset($navOrganizations) && $navOrganizations->isNotEmpty())
            <div class="space-y-2.5 border-b hairline p-3.5">
                <div x-data="{ open: false }" class="relative">
                    <div class="eyebrow mb-1">Organization</div>
                    <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-xl border border-white/[0.08] bg-ink-900/80 px-2.5 py-2 text-left text-xs text-ink-100 hover:border-white/20">
                        <span class="flex items-center gap-2 truncate">
                            <x-avatar :name="$navCurrentOrganization?->name ?? 'O'" type="org" class="!size-5 !rounded-md !text-[10px]" />
                            <span class="truncate font-medium">{{ $navCurrentOrganization?->name ?? 'Select Org' }}</span>
                        </span>
                        <x-icon name="chevron-down" class="size-3.5 text-ink-400" />
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" x-transition.origin.top class="glass absolute left-0 right-0 z-30 mt-1.5 rounded-2xl !bg-ink-900/95 p-1.5">
                        @foreach ($navOrganizations as $org)
                            <form method="POST" action="{{ route('organizations.switch', $org) }}">
                                @csrf
                                <button type="submit" class="nav-link w-full justify-between text-xs {{ $navCurrentOrganization?->id === $org->id ? 'active' : '' }}">
                                    <span class="truncate">{{ $org->name }}</span>
                                    @if ($navCurrentOrganization?->id === $org->id)
                                        <x-icon name="check" class="size-3.5 text-volt-300" />
                                    @endif
                                </button>
                            </form>
                        @endforeach
                        <div class="my-1 border-t hairline"></div>
                        <a href="{{ route('organizations.create') }}" class="nav-link text-xs">
                            <x-icon name="plus" class="size-3.5" /> New organization
                        </a>
                    </div>
                </div>

                <div x-data="{ open: false }" class="relative">
                    <div class="eyebrow mb-1">Active brand</div>
                    @if (isset($navBrands) && $navBrands->isNotEmpty())
                        <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-xl border border-volt-500/25 bg-volt-500/[0.08] px-2.5 py-2 text-left text-xs text-white hover:border-volt-400/40">
                            <span class="truncate font-medium">{{ $navCurrentBrand?->name ?? 'Select Brand' }}</span>
                            <x-icon name="chevron-down" class="size-3.5 text-volt-300" />
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" x-transition.origin.top class="glass absolute left-0 right-0 z-30 mt-1.5 rounded-2xl !bg-ink-900/95 p-1.5">
                            @foreach ($navBrands as $brandItem)
                                <form method="POST" action="{{ route('brands.switch', $brandItem) }}">
                                    @csrf
                                    <button type="submit" class="nav-link w-full justify-between text-xs {{ $navCurrentBrand?->id === $brandItem->id ? 'active' : '' }}">
                                        <span class="truncate">{{ $brandItem->name }}</span>
                                        @if ($navCurrentBrand?->id === $brandItem->id)
                                            <x-icon name="check" class="size-3.5 text-volt-300" />
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @else
                        <a href="{{ route('brands.create') }}" class="btn btn-outline btn-sm w-full text-xs">
                            <x-icon name="plus" class="size-3.5" /> Create first brand
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Grouped Navigation --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3">
            <div class="eyebrow px-3 pt-1 pb-1">Workspace</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <x-icon name="home" class="size-[17px]" /> Overview
            </a>
            <a href="{{ route('ai.assistant') }}" class="nav-link {{ request()->routeIs('ai.assistant') ? 'active' : '' }}">
                <x-icon name="sparkles" class="size-[17px]" /> AI Assistant
            </a>

            <div class="eyebrow px-3 pt-4 pb-1">Planning & Intelligence</div>
            <a href="{{ route('research.index') }}" class="nav-link {{ request()->routeIs('research.index') ? 'active' : '' }}">
                <x-icon name="radar" class="size-[17px]" /> Research & Trends
            </a>
            <a href="{{ route('research.trends') }}" class="nav-link {{ request()->routeIs('research.trends') ? 'active' : '' }}">
                <x-icon name="trending-up" class="size-[17px]" /> Trend Discovery
            </a>
            <a href="{{ route('research.competitors') }}" class="nav-link {{ request()->routeIs('research.competitors') ? 'active' : '' }}">
                <x-icon name="swords" class="size-[17px]" /> Competitors
            </a>
            <a href="{{ route('research.industry') }}" class="nav-link {{ request()->routeIs('research.industry') ? 'active' : '' }}">
                <x-icon name="globe" class="size-[17px]" /> Industry Research
            </a>
            <a href="{{ route('research.opportunities') }}" class="nav-link {{ request()->routeIs('research.opportunities') ? 'active' : '' }}">
                <x-icon name="calendar-heart" class="size-[17px]" /> Opportunities
            </a>
            <a href="{{ route('research.reports') }}" class="nav-link {{ request()->routeIs('research.reports*') ? 'active' : '' }}">
                <x-icon name="file-text" class="size-[17px]" /> Research Reports
            </a>

            <div class="eyebrow px-3 pt-4 pb-1">Content Management</div>
            <a href="{{ route('studio.index') }}" class="nav-link {{ request()->routeIs('studio.index') || request()->routeIs('studio.show') || request()->routeIs('studio.from-calendar') ? 'active' : '' }}">
                <x-icon name="sparkles" class="size-[17px]" /> Content Studio
            </a>
            <a href="{{ route('studio.assets') }}" class="nav-link {{ request()->routeIs('studio.assets*') ? 'active' : '' }}">
                <x-icon name="image" class="size-[17px]" /> Asset Library
            </a>
            <a href="{{ route('studio.image-queue') }}" class="nav-link {{ request()->routeIs('studio.image-queue*') ? 'active' : '' }}">
                <x-icon name="clock" class="size-[17px]" /> Image Queue
            </a>
            <a href="{{ route('content.calendar') }}" class="nav-link {{ request()->routeIs('content.calendar*') ? 'active' : '' }}">
                <x-icon name="calendar" class="size-[17px]" /> Content Calendar
            </a>
            <a href="{{ route('content.strategy') }}" class="nav-link {{ request()->routeIs('content.strategy*') ? 'active' : '' }}">
                <x-icon name="compass" class="size-[17px]" /> Content Strategy
            </a>
            <a href="{{ route('content.pillars') }}" class="nav-link {{ request()->routeIs('content.pillars*') ? 'active' : '' }}">
                <x-icon name="layers" class="size-[17px]" /> Content Pillars
            </a>
            <a href="{{ route('content.batches.index') }}" class="nav-link {{ request()->routeIs('content.batches*') ? 'active' : '' }}">
                <x-icon name="check-square" class="size-[17px]" /> Monthly Batches
            </a>
            <a href="{{ route('approvals.index') }}" class="nav-link {{ request()->routeIs('approvals.index') || request()->routeIs('approvals.pending') || request()->routeIs('approvals.submitted') || request()->routeIs('approvals.history') || request()->routeIs('approvals.show') || request()->routeIs('approvals.review') ? 'active' : '' }}">
                <x-icon name="check-circle" class="size-[17px]" /> Approvals
            </a>
            <a href="{{ route('approvals.workflows') }}" class="nav-link {{ request()->routeIs('approvals.workflows*') ? 'active' : '' }}">
                <x-icon name="git-branch" class="size-[17px]" /> Approval Workflows
            </a>
            <a href="{{ route('approvals.settings') }}" class="nav-link {{ request()->routeIs('approvals.settings*') ? 'active' : '' }}">
                <x-icon name="bell" class="size-[17px]" /> Approval Reminders
            </a>
            <a href="{{ route('publishing.index') }}" class="nav-link {{ request()->routeIs('publishing.index') || request()->routeIs('publishing.show') || request()->routeIs('publishing.queue') || request()->routeIs('publishing.scheduled') || request()->routeIs('publishing.published') || request()->routeIs('publishing.failed') || request()->routeIs('publishing.history') ? 'active' : '' }}">
                <x-icon name="send" class="size-[17px]" /> Publishing
            </a>
            <a href="{{ route('publishing.calendar') }}" class="nav-link {{ request()->routeIs('publishing.calendar*') ? 'active' : '' }}">
                <x-icon name="calendar-check" class="size-[17px]" /> Publishing Calendar
            </a>
            <a href="{{ route('analytics.index') }}" class="nav-link {{ request()->routeIs('analytics.*') ? 'active' : '' }}">
                <x-icon name="bar-chart-2" class="size-[17px]" /> Analytics & Insights
            </a>

            <div class="eyebrow px-3 pt-4 pb-1">Management</div>
            <span class="nav-link opacity-45 cursor-not-allowed justify-between" title="Planned for later phase">
                <span class="flex items-center gap-2.5"><x-icon name="activity" class="size-[17px]" /> Campaigns</span>
                <span class="badge badge-ink">soon</span>
            </span>
            <a href="{{ route('social-accounts.index') }}" class="nav-link {{ request()->routeIs('social-accounts.*') ? 'active' : '' }}">
                <x-icon name="share-2" class="size-[17px]" /> Social Accounts
            </a>
            <a href="{{ route('content.schedule-settings') }}" class="nav-link {{ request()->routeIs('content.schedule-settings*') ? 'active' : '' }}">
                <x-icon name="clock" class="size-[17px]" /> Schedule Settings
            </a>
            <a href="{{ route('integrations.google-drive.index') }}" class="nav-link {{ request()->routeIs('integrations.google-drive.*') ? 'active' : '' }}">
                <x-icon name="hard-drive" class="size-[17px]" /> Google Drive
            </a>
            <a href="{{ route('ai.memories') }}" class="nav-link {{ request()->routeIs('ai.memories') ? 'active' : '' }}">
                <x-icon name="brain" class="size-[17px]" /> Brand Memories
            </a>
            <a href="{{ route('ai.tasks') }}" class="nav-link {{ request()->routeIs('ai.tasks') ? 'active' : '' }}">
                <x-icon name="check-square" class="size-[17px]" /> AI Tasks
            </a>

            <div class="eyebrow px-3 pt-4 pb-1">Administration</div>
            <a href="{{ route('organizations.settings') }}" class="nav-link {{ request()->routeIs('organizations.settings') ? 'active' : '' }}">
                <x-icon name="settings" class="size-[17px]" /> Organization Settings
            </a>
            <a href="{{ route('brands.index') }}" class="nav-link {{ request()->routeIs('brands.*') ? 'active' : '' }}">
                <x-icon name="briefcase" class="size-[17px]" /> Brand Settings
            </a>
            <a href="{{ route('ai.settings') }}" class="nav-link {{ request()->routeIs('ai.settings') ? 'active' : '' }}">
                <x-icon name="cpu" class="size-[17px]" /> AI Settings
            </a>
            @if(auth()->user()?->isSuperAdmin())
                <a href="{{ route('studio.image-settings') }}" class="nav-link {{ request()->routeIs('studio.image-settings*') ? 'active' : '' }}">
                    <x-icon name="sliders" class="size-[17px]" /> Image Provider
                </a>
                <a href="{{ route('publishing.platform-settings') }}" class="nav-link {{ request()->routeIs('publishing.platform-settings*') ? 'active' : '' }}">
                    <x-icon name="share-2" class="size-[17px]" /> Social Platform Apps
                </a>
            @endif
        </nav>

        <div class="border-t hairline p-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link w-full text-coral-400 hover:bg-coral-500/10 hover:text-coral-400">
                    <x-icon name="log-out" class="size-[17px]" /> Sign out
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content Shell --}}
    <div class="lg:pl-[264px]">
        {{-- Sticky Blurred Header (64px) --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b hairline bg-ink-950/80 px-4 backdrop-blur-xl sm:px-6 lg:px-8">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = true" class="btn btn-ghost btn-sm !p-1.5 lg:hidden" aria-label="Open navigation">
                    <x-icon name="menu" class="size-5" />
                </button>
                <div class="hidden items-center gap-2 font-mono text-xs text-ink-400 sm:flex">
                    <x-icon name="globe" class="size-3.5 text-ink-500" />
                    <span>{{ $viewerTz }}</span>
                    <span>·</span>
                    <span>{{ now($viewerTz)->format('D, M d · H:i') }}</span>
                </div>
                @if (isset($navCurrentBrand))
                    <span class="badge badge-volt hidden md:inline-flex">{{ $navCurrentBrand->name }}</span>
                @endif
            </div>

            <div class="flex items-center gap-2.5">
                @livewire('notifications.notification-centre')

                <a href="{{ route('content.calendar') }}" class="btn btn-primary btn-sm hidden sm:inline-flex">
                    <x-icon name="plus" class="size-3.5" /> Plan Content
                </a>

                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-xl border border-white/[0.08] bg-white/[0.03] p-1 pr-2.5 text-xs text-ink-200 hover:border-white/20">
                        <x-avatar :name="auth()->user()->name" />
                        <span class="hidden md:inline font-medium">{{ auth()->user()->name }}</span>
                        <x-icon name="chevron-down" class="size-3.5 text-ink-400" />
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" x-transition.origin.top.right class="glass absolute right-0 z-40 mt-2 w-52 rounded-2xl !bg-ink-900/95 p-1.5">
                        <div class="px-3 py-2 text-xs">
                            <div class="font-medium text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-ink-400 truncate">{{ auth()->user()->email }}</div>
                        </div>
                        <div class="my-1 border-t hairline"></div>
                        <a href="{{ route('organizations.settings') }}" class="nav-link text-xs">
                            <x-icon name="settings" class="size-3.5" /> Organization Settings
                        </a>
                        <a href="{{ route('ai.settings') }}" class="nav-link text-xs">
                            <x-icon name="cpu" class="size-3.5" /> AI & Theme Settings
                        </a>
                        <div class="my-1 border-t hairline"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link w-full text-xs text-coral-400 hover:bg-coral-500/10">
                                <x-icon name="log-out" class="size-3.5" /> Sign out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Soft Radial Glow Behind Top of Page --}}
        <div class="relative">
            <div
                class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 opacity-50 blur-3xl"
                style="background: radial-gradient(60% 100% at 30% 0%, color-mix(in oklab, {{ $isAdminArea ? 'var(--color-flare-500)' : 'var(--color-volt-500)' }} 24%, transparent), transparent 70%);"
                aria-hidden="true"
            ></div>

            <main class="mx-auto max-w-[1400px] px-4 py-8 sm:px-6 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>
</div>

<x-toast />
@livewireScripts
</body>
</html>
