<div class="space-y-6">
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to manage and research its competitors." />
    @else
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-white">Competitors — {{ $brand->name }}</h2>
                <p class="text-xs text-ink-400">Publicly observable positioning, campaigns, and content themes.</p>
            </div>
            <button type="button" wire:click="$toggle('showAddForm')" class="btn btn-primary btn-sm">
                <i data-lucide="plus" class="size-4"></i> Add Competitor
            </button>
        </div>

        @if ($errorMessage)
            <x-notice tone="danger" title="Error">{{ $errorMessage }}</x-notice>
        @endif

        @if ($showAddForm)
            <x-ui.card title="Add Competitor">
                <form wire:submit="addCompetitor" class="grid gap-4 md:grid-cols-12">
                    <div class="md:col-span-4">
                        <label class="label">Competitor Name</label>
                        <input type="text" wire:model="name" class="input">
                        @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-4">
                        <label class="label">Website</label>
                        <input type="url" wire:model="website" class="input" placeholder="https://competitor.com">
                    </div>
                    <div class="md:col-span-4">
                        <label class="label">Category</label>
                        <select wire:model="category" class="input">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-6">
                        <label class="label">Target Market</label>
                        <input type="text" wire:model="targetMarket" class="input">
                    </div>
                    <div class="md:col-span-6">
                        <label class="label">Description</label>
                        <input type="text" wire:model="description" class="input">
                    </div>
                    <div class="md:col-span-12 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showAddForm', false)" class="btn btn-outline btn-sm">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Competitor</button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                @if ($competitors->isEmpty())
                    <x-ui.empty-state icon="swords" title="No competitors added" description="Add direct, indirect, or inspiration brands to track." />
                @else
                    <div class="space-y-3">
                        @foreach ($competitors as $comp)
                            <div class="card card-pad space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-semibold text-white">{{ $comp->name }}</div>
                                        <div class="text-xs text-ink-400">{{ $comp->category->label() }}</div>
                                    </div>
                                    <span class="badge badge-ink">{{ $comp->last_researched_at?->diffForHumans() ?? 'Not researched' }}</span>
                                </div>
                                @if ($comp->website)
                                    <div class="text-xs"><a href="{{ $comp->website }}" target="_blank" rel="noopener" class="text-volt-300 hover:underline">{{ $comp->website }}</a></div>
                                @endif
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <button type="button" wire:click="selectCompetitor({{ $comp->id }})" class="btn btn-outline btn-sm">View Report</button>
                                    <button type="button" wire:click="researchCompetitor({{ $comp->id }})" class="btn btn-primary btn-sm" @disabled(! $liveAvailable)>
                                        Run Research
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-7">
                @if ($selectedCompetitor && $latestSnapshot)
                    <x-ui.card title="Competitor Report: {{ $selectedCompetitor->name }}" subtitle="Researched {{ $latestSnapshot->researched_at?->diffForHumans() }}" icon="file-text">
                        <h4 class="text-sm font-semibold text-white mb-1">Executive Summary</h4>
                        <p class="text-sm text-ink-200 leading-relaxed mb-4">{{ $latestSnapshot->executive_summary }}</p>

                        @if ($latestSnapshot->positioning_analysis)
                            <h4 class="text-sm font-semibold text-white mb-1">Positioning Analysis</h4>
                            <p class="text-sm text-ink-200 leading-relaxed mb-4">{{ $latestSnapshot->positioning_analysis }}</p>
                        @endif

                        <div class="grid gap-4 md:grid-cols-2 text-xs text-ink-200 mb-4">
                            <div>
                                <strong class="text-white block mb-1">Strengths</strong>
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($latestSnapshot->strengths ?? [] as $item) <li>{{ $item }}</li> @endforeach
                                </ul>
                            </div>
                            <div>
                                <strong class="text-white block mb-1">Opportunities for {{ $brand->name }}</strong>
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($latestSnapshot->opportunities_for_brand ?? [] as $item) <li>{{ $item }}</li> @endforeach
                                </ul>
                            </div>
                        </div>

                        @if (! empty($latestSnapshot->sources))
                            <div class="pt-3 border-t hairline text-xs text-ink-300">
                                <strong class="text-white block mb-1">Sources:</strong>
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($latestSnapshot->sources as $src)
                                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener" class="text-volt-300 hover:underline">{{ $src['title'] ?? $src['url'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </x-ui.card>
                @else
                    <x-ui.empty-state icon="file-text" title="No competitor report selected" description="Select a competitor and run research to generate a public intelligence report." />
                @endif
            </div>
        </div>
    @endif
</div>
