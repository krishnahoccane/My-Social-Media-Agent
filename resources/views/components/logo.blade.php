@props(['logoUrl' => null, 'name' => 'SocialAI'])

<div class="flex items-center gap-2.5">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ $name }}" class="size-8 rounded-lg object-cover ring-1 ring-white/10">
    @else
        <div class="flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-volt-400 to-flare-500 text-white shadow-lg shadow-volt-500/25">
            <x-icon name="sparkles" class="size-4" />
        </div>
    @endif
    <span class="display text-base tracking-tight">{{ $name }}</span>
</div>
