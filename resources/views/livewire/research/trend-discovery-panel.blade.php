<div class="space-y-6">
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to discover and manage trends." />
    @else
        <x-ui.card title="Discover Trends for {{ $brand->name }}" subtitle="Source-backed AI trend discovery" icon="trending-up">
            @if ($errorMessage)
                <div class="mb-4"><x-notice tone="danger" title="Error">{{ $errorMessage }}</x-notice></div>
            @endif
            @if (! $liveAvailable)
                <div class="mb-4">
                    <x-notice tone="warning" title="Live search unavailable">
                        Live search provider is not configured. Existing stored trends remain accessible below.
                    </x-notice>
                </div>
            @endif

            <form wire:submit="runDiscovery" class="grid gap-4 md:grid-cols-12 items-end">
                <div class="md:col-span-4">
                    <label class="label">Category</label>
                    <select wire:model="discoverCategory" class="input">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-5">
                    <label class="label">Custom Topic (Optional)</label>
                    <input type="text" wire:model="customTopic" class="input" placeholder="Leave blank to use {{ $brand->industry ?: $brand->name }}">
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled" @disabled(! $liveAvailable)>
                        Run Trend Discovery
                    </button>
                </div>
            </form>
        </x-ui.card>

        {{-- Filters --}}
        <div class="flex flex-wrap items-center gap-3">
            <select wire:model.live="filterCategory" class="input py-2 text-xs w-52">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="input py-2 text-xs w-44">
                <option value="">All Statuses</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-2 text-xs text-ink-200 cursor-pointer">
                <input type="checkbox" wire:model.live="savedOnly" class="size-4 rounded border-white/20 bg-ink-950 text-volt-500">
                <span>Saved only</span>
            </label>
        </div>

        <div class="grid gap-6 {{ $selectedTrend ? 'lg:grid-cols-12' : '' }}">
            <div class="{{ $selectedTrend ? 'lg:col-span-7' : 'w-full' }}">
                @if ($trends->isEmpty())
                    <x-ui.empty-state icon="trending-up" title="No trends found" description="Run trend discovery or adjust your filters." />
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($trends as $trend)
                            <div class="card card-pad flex flex-col justify-between gap-4">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="badge badge-ink">{{ $trend->category->label() }}</span>
                                        <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($trend->status->value) }}">{{ $trend->status->label() }}</span>
                                    </div>
                                    <h3 class="text-sm font-semibold text-white">{{ $trend->title }}</h3>
                                    <p class="text-xs text-ink-300 leading-relaxed">{{ \Illuminate\Support\Str::limit($trend->description, 120) }}</p>
                                </div>

                                <div class="space-y-3 pt-2 border-t hairline">
                                    <div class="flex flex-wrap gap-3 text-xs text-ink-400">
                                        <span>Rel: <strong class="text-white">{{ $trend->relevance_score }}%</strong></span>
                                        <span>Conf: <strong class="text-white">{{ $trend->confidence_score }}%</strong></span>
                                        <span>Sources: <strong class="text-white">{{ count($trend->source_references ?? []) }}</strong></span>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" wire:click="selectTrend({{ $trend->id }})" class="btn btn-outline btn-sm">Details</button>
                                        <button type="button" wire:click="toggleSave({{ $trend->id }})" class="btn btn-sm {{ $trend->is_saved ? 'btn-primary' : 'btn-outline' }}">
                                            {{ $trend->is_saved ? 'Saved' : 'Save' }}
                                        </button>
                                        <button type="button" wire:click="archiveTrend({{ $trend->id }})" class="btn btn-outline btn-sm">Archive</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($selectedTrend)
                <div class="lg:col-span-5">
                    <x-ui.card title="{{ $selectedTrend->title }}" icon="info">
                        <p class="text-sm text-ink-200 leading-relaxed mb-4">{{ $selectedTrend->description }}</p>
                        @if ($selectedTrend->scoring_methodology)
                            <div class="rounded-xl bg-ink-950/60 border hairline p-3 text-xs text-ink-400 mb-4">
                                {{ $selectedTrend->scoring_methodology }}
                            </div>
                        @endif

                        @if ($selectedTrend->ai_explanation)
                            <div class="text-xs text-ink-200 mb-4">
                                <strong class="text-white">AI Explanation:</strong> {{ $selectedTrend->ai_explanation }}
                            </div>
                        @endif

                        @if (! empty($selectedTrend->suggested_opportunities))
                            <div class="text-xs text-ink-200 mb-4">
                                <strong class="text-white">Marketing Opportunities:</strong>
                                <ul class="mt-1 list-disc pl-4 space-y-1">
                                    @foreach ($selectedTrend->suggested_opportunities as $opp)
                                        <li>{{ $opp }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (! empty($selectedTrend->source_references))
                            <div class="text-xs text-ink-200 mb-4">
                                <strong class="text-white">Supporting Sources:</strong>
                                <ul class="mt-1 list-disc pl-4 space-y-1">
                                    @foreach ($selectedTrend->source_references as $src)
                                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener" class="text-volt-300 hover:underline">{{ $src['title'] ?? $src['url'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form wire:submit="saveNotes" class="space-y-3 pt-3 border-t hairline">
                            <label class="label">Internal Notes</label>
                            <textarea wire:model="notesInput" rows="2" class="input"></textarea>
                            <div class="flex justify-between gap-2">
                                <button type="button" wire:click="markIrrelevant({{ $selectedTrend->id }})" class="btn btn-danger btn-sm">Mark Irrelevant</button>
                                <button type="submit" class="btn btn-primary btn-sm">Save Notes</button>
                            </div>
                        </form>
                    </x-ui.card>
                </div>
            @endif
        </div>
    @endif
</div>
