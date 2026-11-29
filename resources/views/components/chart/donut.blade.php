@props(['percent' => 0, 'color' => 'var(--color-volt-500)', 'size' => 'size-16'])

@php
$clamped = max(0, min(100, (float) $percent));
$circumference = 2 * pi() * 18;
$offset = $circumference - ($clamped / 100) * $circumference;
@endphp

<svg viewBox="0 0 44 44" class="{{ $size }}" aria-hidden="true">
    <circle cx="22" cy="22" r="18" fill="none" stroke="var(--color-ink-700)" stroke-width="4" />
    <circle cx="22" cy="22" r="18" fill="none" stroke="{{ $color }}" stroke-width="4"
        stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}"
        stroke-linecap="round" transform="rotate(-90 22 22)" />
</svg>
