<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $brand ? $brand->name . ' · Phase 5' : 'AI Content Studio' }}"
        title="AI Content Studio"
        subtitle="Create multi-format social copy, creative briefs, AI visuals, carousels, and reel storyboards."
    >
        <x-slot:actions>
            <a href="{{ route('studio.image-queue') }}" class="btn btn-outline btn-sm">
                <x-icon name="clock" class="size-3.5" /> Image Queue
            </a>
            <a href="{{ route('studio.assets') }}" class="btn btn-outline btn-sm">
                <x-icon name="image" class="size-3.5" /> Asset Library
            </a>
            @if($brand)
                <button type="button" wire:click="$toggle('showCreateForm')" class="btn btn-primary btn-sm">
                    <x-icon name="plus" class="size-3.5" /> New Studio Project
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if(!$brand)
        <x-notice tone="neutral" title="No active brand selected.">
            Select or create a brand first to start creating content in the AI Content Studio.
        </x-notice>
    @else
        @if($showCreateForm)
            <form wire:submit="createProject" class="card card-pad space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">New Content Studio Project</h2>
                    <button type="button" wire:click="$set('showCreateForm', false)" class="text-xs text-ink-400 hover:text-white">Close</button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label">Project Title</label>
                        <input type="text" wire:model="title" class="input" placeholder="e.g. Summer Launch Carousel & Reel">
                        @error('title') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label">Platform</label>
                        <select wire:model="platform" class="input">
                            @foreach($platforms as $p)
                                <option value="{{ $p->value }}">{{ $p->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label">Content Format</label>
                        <select wire:model="contentFormat" class="input">
                            @foreach($formats as $f)
                                <option value="{{ $f->value }}">{{ $f->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label">Primary Objective</label>
                        <select wire:model="objective" class="input">
                            @foreach($objectives as $o)
                                <option value="{{ $o->value }}">{{ $o->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="label">Topic / Creative Angle (optional)</label>
                        <textarea wire:model="topic" rows="3" class="input" placeholder="Describe the offer, audience pain point, or campaign angle..."></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showCreateForm', false)" class="btn btn-outline btn-sm">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                        <x-icon name="sparkles" class="size-3.5" /> Create Studio Project
                    </button>
                </div>
            </form>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <label class="text-xs text-ink-400">Status:</label>
                <select wire:model.live="statusFilter" class="input py-1.5 text-xs w-44">
                    <option value="">All statuses</option>
                    @foreach(\App\Enums\StudioProjectStatus::cases() as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="text-xs text-ink-500">{{ $projects->count() }} project(s)</div>
        </div>

        @if($projects->isEmpty())
            <div class="card card-pad text-center py-14">
                <x-icon name="sparkles" class="size-8 text-ink-600 mx-auto" />
                <h3 class="mt-3 text-sm font-semibold text-white">No Studio projects yet</h3>
                <p class="mt-1 text-xs text-ink-400">Create a new project or open any Content Calendar entry in Content Studio.</p>
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($projects as $project)
                    <a href="{{ route('studio.show', $project) }}" class="card card-pad hover:border-volt-400/40 transition-colors flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge badge-ink">{{ $project->platform->label() }}</span>
                                <span class="badge {{ $project->status->value === 'completed' ? 'badge-volt' : 'badge-ink' }}">
                                    {{ $project->status->label() }}
                                </span>
                            </div>
                            <h3 class="text-base font-semibold text-white">{{ $project->title }}</h3>
                            <p class="text-xs text-ink-400 line-clamp-2">{{ $project->topic ?: 'No topic description' }}</p>
                        </div>

                        <div class="pt-3 border-t hairline flex items-center justify-between text-xs text-ink-500">
                            <span>{{ $project->content_format->label() }}</span>
                            <div class="flex items-center gap-3">
                                <span>{{ $project->variations_count }} copy</span>
                                <span>{{ $project->assets_count }} assets</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    @endif
</div>
