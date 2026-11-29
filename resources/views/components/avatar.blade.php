@props([
    'name' => 'U',
    'type' => 'user',
])

@php
$initials = collect(explode(' ', trim($name)))
    ->filter()
    ->take(2)
    ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
    ->implode('') ?: 'U';

$gradient = $type === 'org'
    ? 'from-amber-glow to-flare-500 text-ink-950'
    : 'from-volt-400 to-flare-500 text-white';
@endphp

<div {{ $attributes->merge(['class' => "flex size-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br {$gradient} font-mono text-xs font-semibold"]) }}>
    {{ $initials }}
</div>
