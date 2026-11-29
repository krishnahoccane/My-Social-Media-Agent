@props(['label', 'value', 'icon' => 'sparkles', 'hint' => null])
<x-stat :label="$label" :value="$value" :icon="$icon" :hint="$hint" {{ $attributes }} />
