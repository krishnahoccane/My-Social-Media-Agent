@props([
    'id',
    'title',
    'size' => '',
])

<div
    x-data="{ open: false }"
    @open-modal.window="if ($event.detail === '{{ $id }}' || $event.detail?.id === '{{ $id }}') open = true"
    @close-modal.window="open = false"
    @keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    id="{{ $id }}"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}Label"
>
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-black/70 backdrop-blur-sm" @click="open = false"></div>

    <div
        x-show="open"
        x-transition
        class="relative w-full max-w-lg rounded-2xl border border-white/10 bg-ink-900 p-6 shadow-2xl"
    >
        <div class="flex items-center justify-between border-b hairline pb-4 mb-5">
            <h5 class="text-base font-semibold text-white" id="{{ $id }}Label">{{ $title }}</h5>
            <button type="button" @click="open = false" class="text-ink-400 hover:text-white text-sm px-2 py-1 rounded-lg hover:bg-white/[0.06]" aria-label="Close">✕</button>
        </div>

        <div>
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="mt-5 pt-4 border-t hairline flex justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
