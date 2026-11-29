@props([
    'tone' => 'amber',
    'title' => null,
])

@php
$classes = match ($tone) {
    'mint' => 'border-mint-500/25 bg-mint-500/[0.06] text-ink-200',
    'coral' => 'border-coral-500/25 bg-coral-500/[0.06] text-ink-200',
    'sky' => 'border-sky-glow/25 bg-sky-glow/[0.06] text-ink-200',
    'volt' => 'border-volt-500/25 bg-volt-500/[0.06] text-ink-200',
    default => 'border-amber-glow/25 bg-amber-glow/[0.06] text-ink-200',
};
$titleColor = match ($tone) {
    'mint' => 'text-mint-400',
    'coral' => 'text-coral-400',
    'sky' => 'text-sky-glow',
    'volt' => 'text-volt-300',
    default => 'text-amber-glow',
};
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl border p-4 text-sm {$classes}"]) }}>
    @if ($title)
        <span class="font-semibold {{ $titleColor }}">{{ $title }}</span>
    @endif
    {{ $slot }}
</div>
