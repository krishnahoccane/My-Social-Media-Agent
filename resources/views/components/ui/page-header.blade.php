@props(['title', 'subtitle' => null, 'badge' => null])
<x-page-header :title="$title" :subtitle="$subtitle" :eyebrow="$badge">
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset
</x-page-header>
