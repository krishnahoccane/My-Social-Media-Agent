<div>
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to manage and research its competitors." />
    @else
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="h5 fw-bold mb-0">Competitors — {{ $brand->name }}</h2>
                <p class="text-body-secondary small mb-0">Publicly observable positioning, campaigns, and content themes.</p>
            </div>
            <button type="button" wire:click="$toggle('showAddForm')" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                <i data-lucide="plus"></i> Add Competitor
            </button>
        </div>

        @if ($errorMessage)
            <div class="alert alert-danger small">{{ $errorMessage }}</div>
        @endif

        @if ($showAddForm)
            <x-ui.card title="Add Competitor" class="mb-4">
                <form wire:submit="addCompetitor" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Competitor Name</label>
                        <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Website</label>
                        <input type="url" wire:model="website" class="form-control" placeholder="https://competitor.com">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Category</label>
                        <select wire:model="category" class="form-select">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Target Market</label>
                        <input type="text" wire:model="targetMarket" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Description</label>
                        <input type="text" wire:model="description" class="form-control">
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="button" wire:click="$set('showAddForm', false)" class="btn btn-sm btn-outline-secondary">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Save Competitor</button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <div class="row g-4">
            <div class="col-lg-5">
                @if ($competitors->isEmpty())
                    <x-ui.empty-state icon="swords" title="No competitors added" description="Add direct, indirect, or inspiration brands to track." />
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach ($competitors as $comp)
                            <div class="glass-card p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <div class="fw-semibold">{{ $comp->name }}</div>
                                        <div class="text-body-secondary small">{{ $comp->category->label() }}</div>
                                    </div>
                                    <span class="badge badge-glass-secondary">{{ $comp->last_researched_at?->diffForHumans() ?? 'Not researched' }}</span>
                                </div>
                                @if ($comp->website)
                                    <div class="small mb-2"><a href="{{ $comp->website }}" target="_blank" rel="noopener">{{ $comp->website }}</a></div>
                                @endif
                                <div class="d-flex gap-2">
                                    <button type="button" wire:click="selectCompetitor({{ $comp->id }})" class="btn btn-sm btn-outline-secondary">View Report</button>
                                    <button type="button" wire:click="researchCompetitor({{ $comp->id }})" class="btn btn-sm btn-primary" @disabled(! $liveAvailable)>
                                        Run Research
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-7">
                @if ($selectedCompetitor && $latestSnapshot)
                    <x-ui.card title="Competitor Report: {{ $selectedCompetitor->name }}" subtitle="Researched {{ $latestSnapshot->researched_at?->diffForHumans() }}" icon="file-text">
                        <h4 class="h6 fw-semibold">Executive Summary</h4>
                        <p class="small">{{ $latestSnapshot->executive_summary }}</p>

                        @if ($latestSnapshot->positioning_analysis)
                            <h4 class="h6 fw-semibold">Positioning Analysis</h4>
                            <p class="small">{{ $latestSnapshot->positioning_analysis }}</p>
                        @endif

                        <div class="row g-3 small">
                            <div class="col-md-6">
                                <strong>Strengths</strong>
                                <ul class="ps-3 mb-0">
                                    @foreach ($latestSnapshot->strengths ?? [] as $item) <li>{{ $item }}</li> @endforeach
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <strong>Opportunities for {{ $brand->name }}</strong>
                                <ul class="ps-3 mb-0">
                                    @foreach ($latestSnapshot->opportunities_for_brand ?? [] as $item) <li>{{ $item }}</li> @endforeach
                                </ul>
                            </div>
                        </div>

                        @if (! empty($latestSnapshot->sources))
                            <div class="mt-3 pt-2 border-top small">
                                <strong>Sources:</strong>
                                <ul class="ps-3 mb-0">
                                    @foreach ($latestSnapshot->sources as $src)
                                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener">{{ $src['title'] ?? $src['url'] }}</a></li>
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
