@props(['icon' => 'sparkles', 'title' => 'Nothing here yet', 'description' => ''])
<x-empty-state :icon="$icon" :title="$title" :description="$description" {{ $attributes }}>
    @isset($action)
        <x-slot:action>{{ $action }}</x-slot:action>
    @endisset
</x-empty-state>
