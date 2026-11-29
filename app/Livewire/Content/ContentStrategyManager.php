<?php

namespace App\Livewire\Content;

use App\Enums\ContentObjective;
use App\Models\Brand;
use App\Models\ContentPillar;
use App\Models\Organization;
use App\Services\Content\ContentStrategyService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ContentStrategyManager extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $positioning = '';
    public string $communicationStyle = '';
    public string $competitorPositioning = '';
    public string $primaryObjectivesInput = '';
    public string $audienceSegmentsInput = '';
    public string $marketingChannelsInput = '';
    public bool $usePercentageAllocation = true;

    public function mount(TenantContext $tenantContext, ContentStrategyService $strategyService): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $brand = $tenantContext->currentBrand($user);
        $this->brandId = $brand?->id;

        if ($brand) {
            $strategy = $strategyService->getOrCreateStrategy($brand);
            $this->positioning = (string) ($strategy->positioning ?? '');
            $this->communicationStyle = (string) ($strategy->communication_style ?? '');
            $this->competitorPositioning = (string) ($strategy->competitor_positioning ?? '');
            $this->primaryObjectivesInput = implode(', ', $strategy->primary_objectives ?? []);
            $this->audienceSegmentsInput = implode(', ', $strategy->audience_segments ?? []);
            $this->marketingChannelsInput = implode(', ', $strategy->marketing_channels ?? []);
            $this->usePercentageAllocation = $strategy->use_percentage_allocation;
        }
    }

    public function save(ContentStrategyService $strategyService): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $strategyService->updateStrategy($brand, [
            'positioning' => $this->positioning,
            'communication_style' => $this->communicationStyle,
            'competitor_positioning' => $this->competitorPositioning,
            'primary_objectives' => $this->splitList($this->primaryObjectivesInput),
            'audience_segments' => $this->splitList($this->audienceSegmentsInput),
            'marketing_channels' => $this->splitList($this->marketingChannelsInput),
            'use_percentage_allocation' => $this->usePercentageAllocation,
        ], auth()->user());

        $this->dispatch('toast', type: 'success', message: 'Content strategy saved.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    /**
     * @return list<string>
     */
    protected function splitList(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    public function render(ContentStrategyService $strategyService)
    {
        $brand = $this->activeBrand();

        return view('livewire.content.content-strategy-manager', [
            'brand' => $brand,
            'pillars' => $brand ? ContentPillar::forBrand($brand)->where('is_active', true)->orderBy('priority')->get() : collect(),
            'allocation' => $brand ? $strategyService->validatePillarAllocations($brand) : ['total' => 0, 'is_valid' => true],
            'objectives' => ContentObjective::cases(),
        ]);
    }
}
