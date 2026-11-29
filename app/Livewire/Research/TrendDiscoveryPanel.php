<?php

namespace App\Livewire\Research;

use App\Enums\TrendCategory;
use App\Enums\TrendStatus;
use App\Models\Brand;
use App\Models\BrandTrend;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use App\Services\Research\ResearchOrchestrator;
use App\Services\Research\TrendDiscoveryService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

class TrendDiscoveryPanel extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $discoverCategory = 'industry';
    public string $customTopic = '';
    public string $filterCategory = '';
    public string $filterStatus = '';
    public bool $savedOnly = false;

    public ?int $selectedTrendId = null;
    public string $notesInput = '';
    public ?string $errorMessage = null;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
    }

    public function runDiscovery(TrendDiscoveryService $trendService): void
    {
        $this->errorMessage = null;
        $brand = $this->activeBrand();
        if (! $brand) {
            $this->errorMessage = 'Please select or create a brand first.';

            return;
        }

        Gate::authorize('update', $brand);

        try {
            $category = TrendCategory::from($this->discoverCategory);
            $result = $trendService->discover($brand, $category, trim($this->customTopic) ?: null, auth()->user());
            $this->customTopic = '';
            $this->dispatch('toast', type: 'success', message: 'Discovered ' . count($result['trends']) . ' trend(s).');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function toggleSave(int $trendId, TrendDiscoveryService $trendService): void
    {
        $trend = $this->findBrandTrend($trendId);
        $trendService->toggleSave($trend);
    }

    public function archiveTrend(int $trendId, TrendDiscoveryService $trendService): void
    {
        $trend = $this->findBrandTrend($trendId);
        $trendService->archive($trend);
        if ($this->selectedTrendId === $trendId) {
            $this->selectedTrendId = null;
        }
    }

    public function markIrrelevant(int $trendId, TrendDiscoveryService $trendService): void
    {
        $trend = $this->findBrandTrend($trendId);
        $trendService->markIrrelevant($trend);
        if ($this->selectedTrendId === $trendId) {
            $this->selectedTrendId = null;
        }
    }

    public function selectTrend(int $trendId): void
    {
        $trend = $this->findBrandTrend($trendId);
        $this->selectedTrendId = $trend->id;
        $this->notesInput = (string) ($trend->internal_notes ?? '');
    }

    public function saveNotes(TrendDiscoveryService $trendService): void
    {
        if (! $this->selectedTrendId) {
            return;
        }
        $trend = $this->findBrandTrend($this->selectedTrendId);
        $trendService->updateNotes($trend, $this->notesInput);
        $this->dispatch('toast', type: 'success', message: 'Trend notes saved.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId
            ? Brand::forOrganization($this->organization)->find($this->brandId)
            : null;
    }

    protected function findBrandTrend(int $trendId): BrandTrend
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        $trend = BrandTrend::forBrand($brand)->findOrFail($trendId);
        Gate::authorize('update', $brand);

        return $trend;
    }

    public function render(ResearchOrchestrator $orchestrator)
    {
        $brand = $this->activeBrand();
        $trends = $brand
            ? BrandTrend::forBrand($brand)
                ->where('is_archived', false)
                ->when($this->filterCategory !== '', fn ($q) => $q->where('category', $this->filterCategory))
                ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
                ->when($this->savedOnly, fn ($q) => $q->where('is_saved', true))
                ->orderByDesc('opportunity_score')
                ->latest('id')
                ->get()
            : collect();

        $selectedTrend = ($brand && $this->selectedTrendId)
            ? BrandTrend::forBrand($brand)->find($this->selectedTrendId)
            : null;

        return view('livewire.research.trend-discovery-panel', [
            'brand' => $brand,
            'trends' => $trends,
            'selectedTrend' => $selectedTrend,
            'categories' => TrendCategory::cases(),
            'statuses' => TrendStatus::cases(),
            'liveAvailable' => $brand ? $orchestrator->isLiveResearchAvailable($brand) : false,
        ]);
    }
}
