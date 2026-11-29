<div>
    @if (! $brand)
        <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to discover seasonal and event marketing opportunities." />
    @else
        <x-ui.card title="Seasonal & Event Opportunities — {{ $brand->name }}" icon="calendar-heart" class="mb-4">
            @if ($errorMessage)
                <div class="alert alert-danger small">{{ $errorMessage }}</div>
            @endif
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-medium">Target Country / Region</label>
                    <input type="text" wire:model="region" class="form-control form-control-sm" placeholder="e.g. India, United States, Global">
                </div>
                <div class="col-md-4">
                    <button type="button" wire:click="discover" class="btn btn-primary btn-sm w-100" @disabled(! $liveAvailable)>Discover Upcoming Events</button>
                </div>
                <div class="col-md-3">
                    <button type="button" wire:click="$toggle('showCustomForm')" class="btn btn-outline-secondary btn-sm w-100">Add Custom Event</button>
                </div>
            </div>
        </x-ui.card>

        @if ($showCustomForm)
            <x-ui.card title="Add Custom Event / Occasion" class="mb-4">
                <form wire:submit="createCustom" class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-medium">Event Name</label>
                        <input type="text" wire:model="eventName" class="form-control @error('eventName') is-invalid @enderror">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Start Date</label>
                        <input type="date" wire:model="startsOn" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Region</label>
                        <input type="text" wire:model="countryOrRegion" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-medium">Marketing Opportunity</label>
                        <textarea wire:model="marketingOpportunity" rows="2" class="form-control @error('marketingOpportunity') is-invalid @enderror"></textarea>
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <label class="form-check small"><input type="checkbox" wire:model="isRecurring" class="form-check-input"> Recurring annual event</label>
                        <button type="submit" class="btn btn-sm btn-primary">Save Event</button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        @if ($opportunities->isEmpty())
            <x-ui.empty-state icon="calendar-heart" title="No seasonal opportunities recorded" description="Discover relevant upcoming festivals and industry events or add custom occasions." />
        @else
            <div class="row g-3">
                @foreach ($opportunities as $opp)
                    <div class="col-md-6 col-xl-4">
                        <div class="glass-card h-100 p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <span class="badge badge-glass-info">{{ $opp->starts_on->format('M j, Y') }}</span>
                                <span class="badge badge-glass-primary">{{ $opp->relevance_score }}% relevance</span>
                            </div>
                            <h3 class="h6 fw-semibold mb-1">{{ $opp->event_name }}</h3>
                            <div class="text-body-secondary small mb-2">{{ $opp->country_or_region }} • Prep {{ $opp->recommended_prep_days }}d ahead</div>
                            <p class="small mb-0">{{ $opp->marketing_opportunity }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
