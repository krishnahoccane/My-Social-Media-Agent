@props([
    'eyebrow' => null,
    'title',
    'accent' => null,
    'subtitle' => null,
])

<div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        @if ($eyebrow)
            <div class="eyebrow mb-1.5">{{ $eyebrow }}</div>
        @endif
        <h1 class="display text-[28px] sm:text-[32px] leading-tight">
            {{ $title }}
            @if ($accent)
                <span class="serif-accent text-gradient">{{ $accent }}</span>
            @endif
        </h1>
        @if ($subtitle)
            <p class="mt-1.5 text-sm text-ink-400">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
