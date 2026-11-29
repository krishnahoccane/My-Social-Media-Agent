@props([
    'event',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false, data: null }"
    x-on:{{ $event }}.window="data = $event.detail ?? null; open = true"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-60 flex items-center justify-center p-4"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/70 backdrop-blur-sm"
        @click="open = false"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-0.5"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="relative z-10 w-full {{ $maxWidth }} rounded-3xl border border-white/10 bg-ink-900 p-6 shadow-2xl shadow-black/70"
    >
        @if ($title)
            <div class="mb-4 flex items-center justify-between gap-4">
                <h3 class="display text-lg">{{ $title }}</h3>
                <button type="button" @click="open = false" class="btn btn-ghost btn-sm !p-1.5" aria-label="Close modal">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        @endif

        <div>
            {{ $slot }}
        </div>
    </div>
</div>
