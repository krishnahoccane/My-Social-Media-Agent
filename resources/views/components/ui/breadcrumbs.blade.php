@props(['items' => []])
@if (count($items) > 0)
    <nav aria-label="Breadcrumb" class="mb-3 flex flex-wrap items-center gap-1.5 font-mono text-[11px] uppercase tracking-[0.14em] text-ink-400">
        @foreach ($items as $item)
            @if (! $loop->first)
                <span class="text-ink-500">/</span>
            @endif
            @if ($loop->last || empty($item['url']))
                <span class="text-ink-200">{{ $item['label'] }}</span>
            @else
                <a href="{{ $item['url'] }}" class="text-ink-400 hover:text-volt-300 transition-colors">{{ $item['label'] }}</a>
            @endif
        @endforeach
    </nav>
@endif
