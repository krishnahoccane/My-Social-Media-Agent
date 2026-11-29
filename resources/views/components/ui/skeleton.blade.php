@props(['lines' => 3])
<div {{ $attributes->merge(['class' => 'space-y-2']) }} aria-hidden="true">
    @for ($i = 0; $i < $lines; $i++)
        <div class="h-3.5 animate-pulse rounded-lg bg-white/[0.06]" style="width: {{ $i === $lines - 1 ? '65%' : '100%' }};"></div>
    @endfor
</div>
