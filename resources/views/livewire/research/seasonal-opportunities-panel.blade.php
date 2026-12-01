<div class="space-y-6">
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to discover seasonal and event marketing opportunities." />
    @else
        <x-ui.card title="Seasonal & Event Opportunities — {{ $brand->name }}" icon="calendar-heart">
            @if ($errorMessage)
                <div class="mb-4"><x-notice tone="danger" title="Error">{{ $errorMessage }}</x-notice></div>
            @endif
            <div class="grid gap-3 md:grid-cols-12 items-end">
                <div class="md:col-span-5">
                    <label class="label">Target Country / Region</label>
                    <input type="text" wire:model="region" class="input" placeholder="e.g. India, United States, Global">
                </div>
                <div class="md:col-span-4">
                    <button type="button" wire:click="discover" class="btn btn-primary w-full" @disabled(! $liveAvailable)>Discover Upcoming Events</button>
                </div>
                <div class="md:col-span-3">
                    <button type="button" wire:click="$toggle('showCustomForm')" class="btn btn-outline w-full">Add Custom Event</button>
                </div>
            </div>
        </x-ui.card>

        @if ($showCustomForm)
            <x-ui.card title="Add Custom Event / Occasion">
                <form wire:submit="createCustom" class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-12">
                        <div class="md:col-span-5">
                            <label class="label">Event Name</label>
                            <input type="text" wire:model="eventName" class="input">
                        </div>
                        <div class="md:col-span-3">
                            <label class="label">Start Date</label>
                            <input type="date" wire:model="startsOn" class="input">
                        </div>
                        <div class="md:col-span-4">
                            <label class="label">Region</label>
                            <input type="text" wire:model="countryOrRegion" class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Marketing Opportunity</label>
                        <textarea wire:model="marketingOpportunity" rows="2" class="input"></textarea>
                    </div>
                    <div class="flex flex-wrap justify-between items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-xs text-ink-200 cursor-pointer">
                            <input type="checkbox" wire:model="isRecurring" class="size-4 rounded border-white/20 bg-ink-950 text-volt-500">
                            <span>Recurring annual event</span>
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm whitespace-nowrap">Save Event</button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        @if ($opportunities->isEmpty())
            <x-ui.empty-state icon="calendar-heart" title="No seasonal opportunities recorded" description="Discover relevant upcoming festivals and industry events or add custom occasions." />
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($opportunities as $opp)
                    <div class="card card-pad space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="badge badge-sky">{{ $opp->starts_on->format('M j, Y') }}</span>
                            <span class="badge badge-volt">{{ $opp->relevance_score }}% relevance</span>
                        </div>
                        <h3 class="text-sm font-semibold text-white">{{ $opp->event_name }}</h3>
                        <p class="text-xs text-ink-300 leading-relaxed">{{ $opp->marketing_opportunity }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
