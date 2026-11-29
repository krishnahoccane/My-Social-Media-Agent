<?php

namespace App\Livewire\Content;

use App\Models\Brand;
use App\Models\ContentBatch;
use App\Models\Organization;
use App\Services\Content\BatchScheduleService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ContentBatchManager extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public int $year;
    public int $month;
    public int $targetPostCount = 10;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $brand = $tenantContext->currentBrand($user);
        $this->brandId = $brand?->id;

        $now = now($brand?->timezone ?: 'UTC');
        $this->year = $now->year;
        $this->month = $now->month;
    }

    public function generateMonthBatches(BatchScheduleService $batchService): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $this->validate([
            'year' => ['required', 'integer', 'min:2024', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'targetPostCount' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $batchService->generateBatchesForMonth($brand, $this->year, $this->month, $this->targetPostCount);
        $this->dispatch('toast', type: 'success', message: "Generated 3-batch schedule for {$this->year}-" . str_pad((string) $this->month, 2, '0', STR_PAD_LEFT) . '.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render()
    {
        $brand = $this->activeBrand();
        $batches = $brand
            ? ContentBatch::forBrand($brand)->withCount('entries')->orderByDesc('publishing_starts_at')->get()
            : collect();

        return view('livewire.content.content-batch-manager', [
            'brand' => $brand,
            'batches' => $batches,
        ]);
    }
}
