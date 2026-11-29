<div>
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to discover and manage trends." />
    @else
        <x-ui.card title="Discover Trends for {{ $brand->name }}" subtitle="Source-backed AI trend discovery" icon="trending-up" class="mb-4">
            @if ($errorMessage)
                <div class="alert alert-danger small">{{ $errorMessage }}</div>
            @endif
            @if (! $liveAvailable)
                <div class="alert alert-warning small mb-3">
                    Live search provider is not configured. Existing stored trends remain accessible below.
                </div>
            @endif

            <form wire:submit="runDiscovery" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Category</label>
                    <select wire:model="discoverCategory" class="form-select form-select-sm">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-medium">Custom Topic (Optional)</label>
                    <input type="text" wire:model="customTopic" class="form-control form-control-sm" placeholder="Leave blank to use {{ $brand->industry ?: $brand->name }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm w-100" wire:loading.attr="disabled" @disabled(! $liveAvailable)>
                        Run Trend Discovery
                    </button>
                </div>
            </form>
        </x-ui.card>

        {{-- Filters --}}
        <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
            <select wire:model.live="filterCategory" class="form-select form-select-sm" style="width: 210px;">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="form-select form-select-sm" style="width: 170px;">
                <option value="">All Statuses</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </select>
            <label class="form-check form-check-inline small mb-0">
                <input type="checkbox" wire:model.live="savedOnly" class="form-check-input"> Saved only
            </label>
        </div>

        <div class="row g-4">
            <div class="{{ $selectedTrend ? 'col-lg-7' : 'col-12' }}">
                @if ($trends->isEmpty())
                    <x-ui.empty-state icon="trending-up" title="No trends found" description="Run trend discovery or adjust your filters." />
                @else
                    <div class="row g-3">
                        @foreach ($trends as $trend)
                            <div class="col-md-6">
                                <div class="glass-card h-100 p-3 d-flex flex-column justify-content-between gap-2">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <span class="badge badge-glass-secondary small">{{ $trend->category->label() }}</span>
                                            <span class="badge {{ $trend->status->badgeClass() }}">{{ $trend->status->label() }}</span>
                                        </div>
                                        <h3 class="h6 fw-semibold mb-1">{{ $trend->title }}</h3>
                                        <p class="small text-body-secondary mb-2">{{ \Illuminate\Support\Str::limit($trend->description, 120) }}</p>
                                    </div>
                                    <div>
                                        <div class="d-flex flex-wrap gap-2 small text-body-secondary mb-2">
                                            <span>Rel: <strong>{{ $trend->relevance_score }}%</strong></span>
                                            <span>Conf: <strong>{{ $trend->confidence_score }}%</strong></span>
                                            <span>Sources: <strong>{{ count($trend->source_references ?? []) }}</strong></span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <button type="button" wire:click="selectTrend({{ $trend->id }})" class="btn btn-sm btn-outline-primary">Details</button>
                                            <button type="button" wire:click="toggleSave({{ $trend->id }})" class="btn btn-sm {{ $trend->is_saved ? 'btn-primary' : 'btn-outline-secondary' }}">
                                                {{ $trend->is_saved ? 'Saved' : 'Save' }}
                                            </button>
                                            <button type="button" wire:click="archiveTrend({{ $trend->id }})" class="btn btn-sm btn-outline-secondary">Archive</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($selectedTrend)
                <div class="col-lg-5">
                    <x-ui.card title="{{ $selectedTrend->title }}" icon="info">
                        <p class="small mb-2">{{ $selectedTrend->description }}</p>
                        @if ($selectedTrend->scoring_methodology)
                            <div class="glass-panel p-2 small text-body-secondary mb-3">
                                {{ $selectedTrend->scoring_methodology }}
                            </div>
                        @endif

                        @if ($selectedTrend->ai_explanation)
                            <div class="small mb-3">
                                <strong>AI Explanation:</strong> {{ $selectedTrend->ai_explanation }}
                            </div>
                        @endif

                        @if (! empty($selectedTrend->suggested_opportunities))
                            <div class="small mb-3">
                                <strong>Marketing Opportunities:</strong>
                                <ul class="mb-0 ps-3">
                                    @foreach ($selectedTrend->suggested_opportunities as $opp)
                                        <li>{{ $opp }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (! empty($selectedTrend->source_references))
                            <div class="small mb-3">
                                <strong>Supporting Sources:</strong>
                                <ul class="mb-0 ps-3">
                                    @foreach ($selectedTrend->source_references as $src)
                                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener">{{ $src['title'] ?? $src['url'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form wire:submit="saveNotes" class="d-flex flex-column gap-2">
                            <label class="form-label small fw-medium mb-0">Internal Notes</label>
                            <textarea wire:model="notesInput" rows="2" class="form-control form-control-sm"></textarea>
                            <div class="d-flex justify-content-between">
                                <button type="button" wire:click="markIrrelevant({{ $selectedTrend->id }})" class="btn btn-sm btn-outline-danger">Mark Irrelevant</button>
                                <button type="submit" class="btn btn-sm btn-primary">Save Notes</button>
                            </div>
                        </form>
                    </x-ui.card>
                </div>
            @endif
        </div>
    @endif
</div>
