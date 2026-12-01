<div>
    @if ($show)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
            <div class="card card-pad w-full max-w-lg space-y-4 border border-white/10 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-white">Delete Calendar Entry</h3>
                        <p class="mt-1 text-xs text-ink-400">
                            Are you sure you want to delete <strong class="text-white">{{ $entryTitle }}</strong>?
                        </p>
                    </div>
                    <button type="button" wire:click="close" class="text-xs text-ink-400 hover:text-white">Close</button>
                </div>

                <div class="rounded-xl border hairline bg-ink-950/70 p-4 space-y-3">
                    <div class="flex items-center justify-between border-b hairline pb-2.5">
                        <span class="text-xs font-semibold uppercase tracking-wider text-ink-300">Also delete connected items</span>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-volt-300 cursor-pointer">
                            <input type="checkbox" wire:model.live="selectAll" class="size-4 rounded border-white/20 bg-ink-900 text-volt-500">
                            <span>Select All</span>
                        </label>
                    </div>

                    <div class="space-y-2.5 text-sm">
                        <label class="flex items-center justify-between gap-3 text-ink-200 cursor-pointer">
                            <span class="inline-flex items-center gap-2.5">
                                <input type="checkbox" wire:model.live="deleteStudioProjects" class="size-4 rounded border-white/20 bg-ink-900 text-volt-500">
                                <span>Content Studio Projects</span>
                            </span>
                            <span class="badge badge-ink">{{ $counts['studio_projects'] }}</span>
                        </label>

                        <label class="flex items-center justify-between gap-3 text-ink-200 cursor-pointer">
                            <span class="inline-flex items-center gap-2.5">
                                <input type="checkbox" wire:model.live="deleteAssetsAndImages" class="size-4 rounded border-white/20 bg-ink-900 text-volt-500">
                                <span>Connected Assets &amp; Generated Images</span>
                            </span>
                            <span class="badge badge-ink">{{ $counts['assets_and_images'] }}</span>
                        </label>

                        <label class="flex items-center justify-between gap-3 text-ink-200 cursor-pointer">
                            <span class="inline-flex items-center gap-2.5">
                                <input type="checkbox" wire:model.live="deleteScheduledPosts" class="size-4 rounded border-white/20 bg-ink-900 text-volt-500">
                                <span>Scheduled &amp; Publishing Posts</span>
                            </span>
                            <span class="badge badge-ink">{{ $counts['scheduled_posts'] }}</span>
                        </label>

                        <label class="flex items-center justify-between gap-3 text-ink-200 cursor-pointer">
                            <span class="inline-flex items-center gap-2.5">
                                <input type="checkbox" wire:model.live="deleteDriveFiles" class="size-4 rounded border-white/20 bg-ink-900 text-volt-500">
                                <span>Google Drive Archived Files</span>
                            </span>
                            <span class="badge badge-ink">{{ $counts['drive_files'] }}</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" wire:click="close" class="btn btn-outline btn-sm">Cancel</button>
                    <button type="button" wire:click="confirmDelete" wire:loading.attr="disabled" class="btn btn-sm bg-coral-500 hover:bg-coral-400 text-white">
                        <x-icon name="trash" class="size-3.5" />
                        <span wire:loading.remove wire:target="confirmDelete">Delete Entry</span>
                        <span wire:loading wire:target="confirmDelete">Deleting...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
