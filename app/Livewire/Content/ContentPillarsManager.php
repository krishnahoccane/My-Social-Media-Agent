<?php

namespace App\Livewire\Content;

use App\Enums\ContentObjective;
use App\Models\Brand;
use App\Models\ContentPillar;
use App\Models\Organization;
use App\Services\Content\ContentStrategyService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ContentPillarsManager extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public string $objective = 'brand_awareness';
    public string $targetAudience = '';
    public int $targetPercentage = 20;
    public int $priority = 10;
    public bool $isActive = true;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
    }

    public function openForm(?int $pillarId = null): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $this->reset(['editingId', 'name', 'description', 'targetAudience']);
        $this->objective = 'brand_awareness';
        $this->targetPercentage = 20;
        $this->priority = 10;
        $this->isActive = true;

        if ($pillarId) {
            $pillar = ContentPillar::forBrand($brand)->findOrFail($pillarId);
            $this->editingId = $pillar->id;
            $this->name = $pillar->name;
            $this->description = (string) ($pillar->description ?? '');
            $this->objective = $pillar->objective->value;
            $this->targetAudience = (string) ($pillar->target_audience ?? '');
            $this->targetPercentage = $pillar->target_percentage;
            $this->priority = $pillar->priority;
            $this->isActive = $pillar->is_active;
        }

        $this->showForm = true;
    }

    public function save(ContentStrategyService $strategyService): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'objective' => ['required', Rule::in(array_column(ContentObjective::cases(), 'value'))],
            'targetAudience' => ['nullable', 'string', 'max:255'],
            'targetPercentage' => ['required', 'integer', 'min:0', 'max:100'],
            'priority' => ['required', 'integer', 'min:1', 'max:100'],
            'isActive' => ['boolean'],
        ]);

        $pillar = $this->editingId ? ContentPillar::forBrand($brand)->findOrFail($this->editingId) : null;

        $strategyService->upsertPillar($brand, [
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'objective' => $validated['objective'],
            'target_audience' => $validated['targetAudience'] ?: null,
            'target_percentage' => $validated['targetPercentage'],
            'priority' => $validated['priority'],
            'is_active' => $validated['isActive'],
        ], $pillar, auth()->user());

        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: 'Content pillar saved.');
    }

    public function deletePillar(int $pillarId): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        ContentPillar::forBrand($brand)->findOrFail($pillarId)->delete();
        $this->dispatch('toast', type: 'success', message: 'Content pillar removed.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render(ContentStrategyService $strategyService)
    {
        $brand = $this->activeBrand();

        return view('livewire.content.content-pillars-manager', [
            'brand' => $brand,
            'pillars' => $brand ? ContentPillar::forBrand($brand)->orderBy('priority')->get() : collect(),
            'allocation' => $brand ? $strategyService->validatePillarAllocations($brand) : ['total' => 0, 'is_valid' => true],
            'objectives' => ContentObjective::cases(),
        ]);
    }
}
