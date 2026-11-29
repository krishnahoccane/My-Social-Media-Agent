@props(['values' => [12, 18, 15, 22, 28, 25, 34], 'color' => 'var(--color-volt-400)'])

@php
$max = max($values) ?: 1;
$min = min($values);
$range = max(1, $max - $min);
$count = max(2, count($values));
$points = [];
foreach ($values as $i => $v) {
    $x = round(($i / ($count - 1)) * 120, 1);
    $y = round(28 - (($v - $min) / $range) * 22, 1);
    $points[] = "{$x},{$y}";
}
$polyline = implode(' ', $points);
@endphp

<svg viewBox="0 0 120 32" class="h-8 w-full overflow-visible" aria-hidden="true">
    <polyline fill="none" stroke="{{ $color }}" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" points="{{ $polyline }}" />
</svg>
