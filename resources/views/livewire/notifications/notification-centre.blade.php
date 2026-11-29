<div x-data="{ open: false }" class="relative">
    <button type="button" @click="open = !open" class="btn btn-ghost btn-sm relative !p-2" aria-label="Notifications">
        <x-icon name="bell" class="size-4" />
        @if ($unreadCount > 0)
            <span class="absolute right-1 top-1 flex size-2 rounded-full bg-flare-500"></span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        @click.outside="open = false"
        x-transition.origin.top.right
        class="glass absolute right-0 z-40 mt-2 w-80 rounded-2xl !bg-ink-900/95 p-0 overflow-hidden"
    >
        <div class="flex items-center justify-between border-b hairline px-4 py-3">
            <span class="text-xs font-semibold text-white">Notifications</span>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-[11px] text-volt-300 hover:text-white">Mark all read</button>
            @endif
        </div>
        <div class="max-h-72 overflow-y-auto divide-y divide-white/[0.04]">
            @forelse ($notifications as $notification)
                <div class="px-4 py-3 {{ $notification->read_at ? 'opacity-65' : 'bg-white/[0.02]' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-medium text-white">{{ $notification->data['title'] ?? 'Notification' }}</div>
                            <div class="mt-0.5 text-xs text-ink-400">{{ $notification->data['message'] ?? '' }}</div>
                            <div class="mt-1 font-mono text-[10px] text-ink-500">{{ $notification->created_at->diffForHumans() }}</div>
                        </div>
                        @if (! $notification->read_at)
                            <button type="button" wire:click="markAsRead('{{ $notification->id }}')" class="btn btn-ghost btn-sm !p-1" aria-label="Mark as read">
                                <x-icon name="check" class="size-3.5 text-mint-400" />
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-xs text-ink-500">
                    No notifications yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
