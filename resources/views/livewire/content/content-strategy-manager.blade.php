<div>
    @if (! $brand)
        <x-empty-state icon="briefcase" title="No active brand selected" description="Select or create a brand to configure its content strategy." />
    @else
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
            <div class="card card-pad">
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="label">Brand positioning</label>
                        <textarea wire:model="positioning" rows="3" class="input" placeholder="How {{ $brand->name }} is positioned in the market..."></textarea>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label">Primary objectives <span class="text-ink-500">(comma-separated)</span></label>
                            <input type="text" wire:model="primaryObjectivesInput" class="input" placeholder="brand_awareness, lead_generation">
                        </div>
                        <div>
                            <label class="label">Audience segments <span class="text-ink-500">(comma-separated)</span></label>
                            <input type="text" wire:model="audienceSegmentsInput" class="input" placeholder="founders, creators">
                        </div>
                    </div>
                    <div>
                        <label class="label">Communication style</label>
                        <textarea wire:model="communicationStyle" rows="2" class="input"></textarea>
                    </div>
                    <div>
                        <label class="label">Competitor positioning</label>
                        <textarea wire:model="competitorPositioning" rows="2" class="input"></textarea>
                    </div>
                    <div>
                        <label class="label">Marketing channels <span class="text-ink-500">(comma-separated)</span></label>
                        <input type="text" wire:model="marketingChannelsInput" class="input" placeholder="instagram, linkedin, youtube">
                    </div>
                    <label class="flex items-center gap-2 text-xs text-ink-300">
                        <input type="checkbox" wire:model="usePercentageAllocation" class="size-4 accent-volt-500">
                        Require active content pillar allocations to total 100%
                    </label>
                    <button type="submit" class="btn btn-primary">Save content strategy</button>
                </form>
            </div>

            <div class="space-y-4">
                <div class="card card-pad">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-semibold text-white">Pillar allocation</h2>
                        <span class="badge {{ $allocation['is_valid'] ? 'badge-mint' : 'badge-amber' }}">{{ $allocation['total'] }}%</span>
                    </div>
                    @if ($pillars->isEmpty())
                        <x-empty-state icon="layers" title="No active pillars" description="Add content pillars to balance your content mix.">
                            <x-slot:action>
                                <a href="{{ route('content.pillars') }}" class="btn btn-outline btn-sm">Manage pillars</a>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($pillars as $pillar)
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-ink-200">{{ $pillar->name }}</span>
                                    <span class="font-mono text-white">{{ $pillar->target_percentage }}%</span>
                                </div>
                            @endforeach
                        </div>
                        <a href="{{ route('content.pillars') }}" class="btn btn-outline btn-sm w-full mt-4">Edit pillars</a>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
