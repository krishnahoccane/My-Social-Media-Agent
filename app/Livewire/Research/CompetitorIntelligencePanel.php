<?php

namespace App\Livewire\Research;

use App\Enums\CompetitorCategory;
use App\Models\Brand;
use App\Models\BrandCompetitor;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use App\Services\Research\CompetitorResearchService;
use App\Services\Research\ResearchOrchestrator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

class CompetitorIntelligencePanel extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public bool $showAddForm = false;
    public string $name = '';
    public string $website = '';
    public string $category = 'direct';
    public string $targetMarket = '';
    public string $description = '';
    public string $notes = '';

    public ?int $selectedCompetitorId = null;
    public ?string $errorMessage = null;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
    }

    public function addCompetitor(CompetitorResearchService $service): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:500'],
            'category' => ['required', Rule::in(array_column(CompetitorCategory::cases(), 'value'))],
            'targetMarket' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $competitor = $service->createCompetitor($brand, [
            'name' => $validated['name'],
            'website' => $validated['website'] ?: null,
            'category' => $validated['category'],
            'target_market' => $validated['targetMarket'] ?: null,
            'description' => $validated['description'] ?: null,
            'notes' => $validated['notes'] ?: null,
        ], auth()->user());

        $this->reset(['showAddForm', 'name', 'website', 'targetMarket', 'description', 'notes']);
        $this->category = 'direct';
        $this->selectedCompetitorId = $competitor->id;
        $this->dispatch('toast', type: 'success', message: "Competitor \"{$competitor->name}\" added.");
    }

    public function researchCompetitor(int $competitorId, CompetitorResearchService $service): void
    {
        $this->errorMessage = null;
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $competitor = BrandCompetitor::forBrand($brand)->findOrFail($competitorId);

        try {
            $service->researchCompetitor($competitor, auth()->user());
            $this->selectedCompetitorId = $competitor->id;
            $this->dispatch('toast', type: 'success', message: "Competitor research completed for {$competitor->name}.");
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function selectCompetitor(int $competitorId): void
    {
        $this->selectedCompetitorId = $competitorId;
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render(ResearchOrchestrator $orchestrator)
    {
        $brand = $this->activeBrand();
        $competitors = $brand
            ? BrandCompetitor::forBrand($brand)->with('snapshots')->orderBy('name')->get()
            : collect();

        $selected = ($brand && $this->selectedCompetitorId)
            ? $competitors->firstWhere('id', $this->selectedCompetitorId)
            : $competitors->first();

        return view('livewire.research.competitor-intelligence-panel', [
            'brand' => $brand,
            'competitors' => $competitors,
            'selectedCompetitor' => $selected,
            'latestSnapshot' => $selected?->snapshots->first(),
            'categories' => CompetitorCategory::cases(),
            'liveAvailable' => $brand ? $orchestrator->isLiveResearchAvailable($brand) : false,
        ]);
    }
}
