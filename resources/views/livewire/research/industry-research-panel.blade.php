<div class="space-y-6">
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to conduct industry-level research." />
    @else
        <x-ui.card title="Industry & Market Research — {{ $brand->name }}" subtitle="Ask custom industry questions backed by verified sources." icon="globe">
            @if ($errorMessage)
                <div class="mb-4"><x-notice tone="danger" title="Error">{{ $errorMessage }}</x-notice></div>
            @endif
            <form wire:submit="runResearch" class="flex flex-col gap-4 md:flex-row md:items-end">
                <div class="flex-1 min-w-0">
                    <label class="label">Research Question</label>
                    <input type="text" wire:model="question" class="input" placeholder="e.g. Identify emerging social media and consumer trends in {{ $brand->industry ?: 'our industry' }}">
                    @error('question') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
                </div>
                <div class="w-full md:w-44 shrink-0">
                    <label class="label">Research Period</label>
                    <input type="text" wire:model="researchPeriod" class="input">
                </div>
                <div class="shrink-0">
                    <button type="submit" class="btn btn-primary whitespace-nowrap w-full md:w-auto" @disabled(! $liveAvailable)>
                        Run Industry Research
                    </button>
                </div>
            </form>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <x-ui.card title="Saved Industry Reports" icon="list">
                    <div class="space-y-2">
                        @forelse ($reports as $rep)
                            <button type="button" wire:click="$set('selectedReportId', {{ $rep->id }})" class="btn btn-sm w-full text-left justify-between {{ $selectedReport?->id === $rep->id ? 'btn-primary' : 'btn-outline' }}">
                                <span class="truncate">{{ $rep->title }}</span>
                                <span class="text-[11px] opacity-75 shrink-0">{{ $rep->researched_at?->format('M j') }}</span>
                            </button>
                        @empty
                            <div class="text-xs text-ink-400">No industry reports yet.</div>
                        @endforelse
                    </div>
                </x-ui.card>
            </div>
            <div class="lg:col-span-8">
                @if ($selectedReport)
                    <x-ui.card title="{{ $selectedReport->title }}" subtitle="Period: {{ $selectedReport->research_period }} · {{ $selectedReport->confidence_assessment }}" icon="file-text">
                        <p class="text-xs text-ink-400 mb-4"><strong class="text-white">Question:</strong> {{ $selectedReport->research_question }}</p>
                        <h4 class="text-sm font-semibold text-white mb-1">Executive Summary</h4>
                        <p class="text-sm text-ink-200 leading-relaxed mb-4">{{ $selectedReport->executive_summary }}</p>

                        <div class="grid gap-4 md:grid-cols-2 text-xs text-ink-200 mb-4">
                            <div>
                                <strong class="text-white block mb-1">Key Findings</strong>
                                <ul class="list-disc pl-4 space-y-1">@foreach ($selectedReport->key_findings ?? [] as $f) <li>{{ $f }}</li> @endforeach</ul>
                            </div>
                            <div>
                                <strong class="text-white block mb-1">Opportunities</strong>
                                <ul class="list-disc pl-4 space-y-1">@foreach ($selectedReport->opportunities ?? [] as $o) <li>{{ $o }}</li> @endforeach</ul>
                            </div>
                        </div>

                        @if (! empty($selectedReport->sources))
                            <div class="pt-3 border-t hairline text-xs text-ink-300">
                                <strong class="text-white block mb-1">Sources:</strong>
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($selectedReport->sources as $src)
                                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener" class="text-volt-300 hover:underline">{{ $src['title'] ?? $src['url'] }}</a></li>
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
