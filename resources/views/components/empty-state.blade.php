@props([
    'icon' => 'sparkles',
    'title' => 'Nothing here yet',
    'description' => '',
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-white/10 bg-ink-950/40 px-6 py-10 text-center']) }}>
    <div class="mx-auto mb-3 flex size-10 items-center justify-center rounded-xl border border-white/[0.08] bg-white/[0.03] text-volt-300">
        <x-icon :name="$icon" class="size-5" />
    </div>
    <h3 class="text-sm font-semibold text-white">{{ $title }}</h3>
    @if ($description)
        <p class="mx-auto mt-1 max-w-md text-xs text-ink-400">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
