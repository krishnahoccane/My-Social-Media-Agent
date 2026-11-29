@props(['title' => null, 'subtitle' => null, 'icon' => null])

<div {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b hairline p-5 sm:p-6">
            <div class="flex items-center gap-2.5">
                @if ($icon)
                    <x-icon :name="$icon" class="size-4 text-volt-300" />
                @endif
                <div>
                    @if ($title)
                        <h2 class="text-base font-semibold text-white">{{ $title }}</h2>
                    @endif
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-ink-400">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="card-pad">
        {{ $slot }}
    </div>
</div>
