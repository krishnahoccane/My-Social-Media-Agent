<?php

namespace App\Livewire\Research;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\SeasonalOpportunity;
use App\Services\Context\TenantContext;
use App\Services\Research\ResearchOrchestrator;
use App\Services\Research\SeasonalOpportunityService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

class SeasonalOpportunitiesPanel extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $region = 'Global';
    public bool $showCustomForm = false;
    public string $eventName = '';
    public string $startsOn = '';
    public string $countryOrRegion = 'Global';
    public string $marketingOpportunity = '';
    public bool $isRecurring = false;
    public ?string $errorMessage = null;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->startsOn = now()->addDays(14)->toDateString();
    }

    public function discover(SeasonalOpportunityService $service): void
    {
        $this->errorMessage = null;
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        try {
            $items = $service->discover($brand, trim($this->region) ?: 'Global', 3, auth()->user());
            $this->dispatch('toast', type: 'success', message: 'Discovered ' . count($items) . ' seasonal opportunity(ies).');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function createCustom(SeasonalOpportunityService $service): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $validated = $this->validate([
            'eventName' => ['required', 'string', 'max:255'],
            'startsOn' => ['required', 'date'],
            'countryOrRegion' => ['required', 'string', 'max:120'],
            'marketingOpportunity' => ['required', 'string', 'max:2000'],
            'isRecurring' => ['boolean'],
        ]);

        $service->createCustom($brand, [
            'event_name' => $validated['eventName'],
            'starts_on' => $validated['startsOn'],
            'country_or_region' => $validated['countryOrRegion'],
            'marketing_opportunity' => $validated['marketingOpportunity'],
            'is_recurring' => $validated['isRecurring'],
        ], auth()->user());

        $this->reset(['showCustomForm', 'eventName', 'marketingOpportunity']);
        $this->isRecurring = false;
        $this->dispatch('toast', type: 'success', message: 'Custom seasonal opportunity added.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render(ResearchOrchestrator $orchestrator)
    {
        $brand = $this->activeBrand();
        $opportunities = $brand
            ? SeasonalOpportunity::forBrand($brand)->orderBy('starts_on')->get()
            : collect();

        return view('livewire.research.seasonal-opportunities-panel', [
            'brand' => $brand,
            'opportunities' => $opportunities,
            'liveAvailable' => $brand ? $orchestrator->isLiveResearchAvailable($brand) : false,
        ]);
    }
}
