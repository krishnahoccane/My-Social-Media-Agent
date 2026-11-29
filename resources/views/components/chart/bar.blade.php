@props(['items' => [], 'labelKey' => 'label', 'valueKey' => 'value'])

@php
    $collection = collect($items)->filter(fn ($i) => ($i[$valueKey] ?? null) !== null);
    $max = max(1, (float) ($collection->max($valueKey) ?? 1));
@endphp

@if($collection->isEmpty())
    <div class="text-xs text-ink-500 py-6 text-center">No comparable metric values recorded for this period.</div>
@else
    <div class="space-y-3">
        @foreach($collection as $item)
            @php($val = (float) $item[$valueKey])
            @php($pct = min(100, round(($val / $max) * 100, 1)))
            <div class="space-y-1">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-ink-200 font-medium capitalize">{{ $item[$labelKey] }}</span>
                    <span class="text-ink-300 font-mono">{{ number_format($val) }}</span>
                </div>
                <div class="h-2 rounded-full bg-ink-900 overflow-hidden">
                    <div class="h-full rounded-full bg-volt-500" style="width: {{ $pct }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
