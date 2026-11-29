<?php

namespace App\Livewire\AI;

use App\Enums\AiMemoryCategory;
use App\Models\AiMemory;
use App\Models\Brand;
use App\Models\Organization;
use App\Services\AI\BrandMemoryService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class BrandMemoriesManager extends Component
{
    public Organization $organization;
    public ?int $selectedBrandId = null;
    public string $categoryFilter = '';

    public bool $showForm = false;
    public ?int $editingMemoryId = null;
    public string $category = 'business_facts';
    public string $content = '';
    public float $confidence = 0.90;
    public bool $isActive = true;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->selectedBrandId = $tenantContext->currentBrand($user)?->id;
    }

    public function openForm(?int $memoryId = null): void
    {
        $this->resetForm();

        if ($memoryId) {
            $memory = AiMemory::where('organization_id', $this->organization->id)->findOrFail($memoryId);
            Gate::authorize('update', $memory->brand);

            $this->editingMemoryId = $memory->id;
            $this->selectedBrandId = $memory->brand_id;
            $this->category = $memory->category->value;
            $this->content = $memory->content;
            $this->confidence = (float) $memory->confidence;
            $this->isActive = $memory->is_active;
        }

        $this->showForm = true;
    }

    public function save(BrandMemoryService $memoryService): void
    {
        $brand = Brand::forOrganization($this->organization)->findOrFail($this->selectedBrandId);
        Gate::authorize('update', $brand);

        $validated = $this->validate([
            'category' => ['required', Rule::in(array_column(AiMemoryCategory::cases(), 'value'))],
            'content' => ['required', 'string', 'min:5', 'max:3000'],
            'confidence' => ['required', 'numeric', 'min:0.1', 'max:1.0'],
            'isActive' => ['boolean'],
        ]);

        if ($this->editingMemoryId) {
            $memory = AiMemory::where('organization_id', $this->organization->id)
                ->forBrand($brand)
                ->findOrFail($this->editingMemoryId);

            $memoryService->update($memory, [
                'category' => $validated['category'],
                'content' => $validated['content'],
                'confidence' => $validated['confidence'],
                'is_active' => $validated['isActive'],
            ]);
        } else {
            $memoryService->store($brand, [
                'category' => $validated['category'],
                'content' => $validated['content'],
                'confidence' => $validated['confidence'],
                'is_active' => $validated['isActive'],
            ], auth()->user());
        }

        $this->resetForm();
        $this->dispatch('toast', type: 'success', message: 'Brand memory saved.');
    }

    public function toggleActive(int $memoryId, BrandMemoryService $memoryService): void
    {
        $memory = AiMemory::where('organization_id', $this->organization->id)->findOrFail($memoryId);
        Gate::authorize('update', $memory->brand);

        $memoryService->update($memory, ['is_active' => ! $memory->is_active]);
    }

    public function deleteMemory(int $memoryId, BrandMemoryService $memoryService): void
    {
        $memory = AiMemory::where('organization_id', $this->organization->id)->findOrFail($memoryId);
        Gate::authorize('update', $memory->brand);

        $memoryService->delete($memory);
        $this->dispatch('toast', type: 'success', message: 'Brand memory deleted.');
    }

    public function resetForm(): void
    {
        $this->reset(['showForm', 'editingMemoryId', 'content']);
        $this->category = 'business_facts';
        $this->confidence = 0.90;
        $this->isActive = true;
    }

    public function render()
    {
        $brands = Brand::forOrganization($this->organization)->orderBy('name')->get();
        $memories = $this->selectedBrandId
            ? AiMemory::where('organization_id', $this->organization->id)
                ->where('brand_id', $this->selectedBrandId)
                ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
                ->latest('id')
                ->get()
            : collect();

        return view('livewire.ai.brand-memories-manager', [
            'brands' => $brands,
            'memories' => $memories,
            'categories' => AiMemoryCategory::cases(),
        ]);
    }
}
