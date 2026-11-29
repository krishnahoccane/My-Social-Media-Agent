@props([
    'label',
    'value',
    'icon' => 'sparkles',
    'hint' => null,
    'delta' => null,
    'positive' => true,
])

<div {{ $attributes->merge(['class' => 'card card-pad group relative overflow-hidden']) }}>
    <div class="pointer-events-none absolute -right-6 -top-6 size-24 rounded-full bg-volt-500/20 opacity-0 blur-2xl transition-opacity duration-300 group-hover:opacity-100" aria-hidden="true"></div>
    <div class="flex items-start justify-between gap-3">
        <div>
            <div class="text-[13px] text-ink-400">{{ $label }}</div>
            <div class="mt-2 font-mono text-[28px] font-semibold leading-none tracking-tight text-white">{{ $value }}</div>
            @if ($delta)
                <div class="mt-2 flex items-center gap-1.5 text-xs">
                    <span class="{{ $positive ? 'text-mint-400' : 'text-coral-400' }} font-mono">{{ $delta }}</span>
                    @if ($hint)
                        <span class="text-ink-500">{{ $hint }}</span>
                    @endif
                </div>
            @elseif ($hint)
                <div class="mt-2 text-xs text-ink-500">{{ $hint }}</div>
            @endif
        </div>
        <div class="flex size-9 items-center justify-center rounded-xl border border-white/[0.08] bg-white/[0.03] text-volt-300">
            <x-icon :name="$icon" class="size-4" />
        </div>
    </div>
    @isset($spark)
        <div class="mt-3">{{ $spark }}</div>
    @endisset
</div>
