<div>
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to conduct industry-level research." />
    @else
        <x-ui.card title="Industry & Market Research — {{ $brand->name }}" subtitle="Ask custom industry questions backed by verified sources." icon="globe" class="mb-4">
            @if ($errorMessage)
                <div class="alert alert-danger small">{{ $errorMessage }}</div>
            @endif
            <form wire:submit="runResearch" class="row g-3">
                <div class="col-md-9">
                    <label class="form-label small fw-medium">Research Question</label>
                    <input type="text" wire:model="question" class="form-control @error('question') is-invalid @enderror" placeholder="e.g. Identify emerging social media and consumer trends in {{ $brand->industry ?: 'our industry' }}">
                    @error('question') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Research Period</label>
                    <input type="text" wire:model="researchPeriod" class="form-control">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary btn-sm" @disabled(! $liveAvailable)>Run Industry Research</button>
                </div>
            </form>
        </x-ui.card>

        <div class="row g-4">
            <div class="col-lg-4">
                <x-ui.card title="Saved Industry Reports" icon="list">
                    @forelse ($reports as $rep)
                        <button type="button" wire:click="$set('selectedReportId', {{ $rep->id }})" class="btn btn-sm text-start w-100 mb-2 {{ $selectedReport?->id === $rep->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                            <div class="fw-medium text-truncate">{{ $rep->title }}</div>
                            <div style="font-size: 0.72rem;">{{ $rep->researched_at?->format('M j, Y') }}</div>
                        </button>
                    @empty
                        <div class="small text-body-secondary">No industry reports yet.</div>
                    @endforelse
                </x-ui.card>
            </div>
            <div class="col-lg-8">
                @if ($selectedReport)
                    <x-ui.card title="{{ $selectedReport->title }}" subtitle="Period: {{ $selectedReport->research_period }} • {{ $selectedReport->confidence_assessment }}" icon="file-text">
                        <p class="small text-body-secondary mb-3"><strong>Question:</strong> {{ $selectedReport->research_question }}</p>
                        <h4 class="h6 fw-semibold">Executive Summary</h4>
                        <p class="small">{{ $selectedReport->executive_summary }}</p>

                        <div class="row g-3 small">
                            <div class="col-md-6">
                                <strong>Key Findings</strong>
                                <ul class="ps-3">@foreach ($selectedReport->key_findings ?? [] as $f) <li>{{ $f }}</li> @endforeach</ul>
                            </div>
                            <div class="col-md-6">
                                <strong>Opportunities</strong>
                                <ul class="ps-3">@foreach ($selectedReport->opportunities ?? [] as $o) <li>{{ $o }}</li> @endforeach</ul>
                            </div>
                        </div>

                        @if (! empty($selectedReport->sources))
                            <div class="pt-2 border-top small">
                                <strong>Sources:</strong>
                                <ul class="ps-3 mb-0">
                                    @foreach ($selectedReport->sources as $src)
                                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener">{{ $src['title'] ?? $src['url'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </x-ui.card>
                @else
                    <x-ui.empty-state icon="globe" title="No industry report selected" description="Run an industry research query to view findings, opportunities, risks, and sources." />
                @endif
            </div>
        </div>
    @endif
</div>
