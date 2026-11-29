<?php

namespace App\Livewire\Brands;

use App\Models\Brand;
use App\Models\BrandGuideline;
use App\Models\BrandProduct;
use App\Services\Brand\BrandService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class BrandKnowledgeManager extends Component
{
    public Brand $brand;

    public string $activeTab = 'products';

    // Product form fields
    public ?int $editingProductId = null;
    public bool $showProductForm = false;
    public string $productType = 'product';
    public string $productName = '';
    public string $productSku = '';
    public string $productCategory = '';
    public string $productShortDescription = '';
    public string $productDescription = '';
    public string $productPrice = '';
    public string $productCurrency = 'USD';
    public string $productUrl = '';
    public string $productKeyFeatures = '';
    public string $productTargetBenefits = '';
    public bool $productIsActive = true;

    // Guideline form fields
    public ?int $editingGuidelineId = null;
    public bool $showGuidelineForm = false;
    public string $guidelineCategory = 'voice';
    public string $guidelineTitle = '';
    public string $guidelineContent = '';
    public string $guidelineDoRules = '';
    public string $guidelineDontRules = '';
    public int $guidelinePriority = 10;
    public bool $guidelineIsActive = true;

    public function mount(Brand $brand): void
    {
        Gate::authorize('view', $brand);
        $this->brand = $brand;
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['products', 'guidelines'], true) ? $tab : 'products';
    }

    public function openProductForm(?int $productId = null): void
    {
        Gate::authorize('update', $this->brand);
        $this->resetProductForm();

        if ($productId) {
            $product = BrandProduct::forBrand($this->brand)->findOrFail($productId);
            $this->editingProductId = $product->id;
            $this->productType = $product->type;
            $this->productName = $product->name;
            $this->productSku = $product->sku_or_code ?? '';
            $this->productCategory = $product->category ?? '';
            $this->productShortDescription = $product->short_description ?? '';
            $this->productDescription = $product->description ?? '';
            $this->productPrice = $product->price !== null ? (string) $product->price : '';
            $this->productCurrency = $product->currency ?? 'USD';
            $this->productUrl = $product->url ?? '';
            $this->productKeyFeatures = implode("\n", $product->key_features ?? []);
            $this->productTargetBenefits = implode("\n", $product->target_benefits ?? []);
            $this->productIsActive = $product->is_active;
        }

        $this->showProductForm = true;
    }

    public function saveProduct(BrandService $brandService): void
    {
        Gate::authorize('update', $this->brand);

        $validated = $this->validate([
            'productType' => ['required', 'in:product,service'],
            'productName' => ['required', 'string', 'max:255'],
            'productSku' => ['nullable', 'string', 'max:100'],
            'productCategory' => ['nullable', 'string', 'max:120'],
            'productShortDescription' => ['nullable', 'string', 'max:500'],
            'productDescription' => ['nullable', 'string', 'max:5000'],
            'productPrice' => ['nullable', 'numeric', 'min:0'],
            'productCurrency' => ['required', 'string', 'size:3'],
            'productUrl' => ['nullable', 'url', 'max:255'],
            'productKeyFeatures' => ['nullable', 'string', 'max:3000'],
            'productTargetBenefits' => ['nullable', 'string', 'max:3000'],
            'productIsActive' => ['boolean'],
        ]);

        $product = $this->editingProductId
            ? BrandProduct::forBrand($this->brand)->findOrFail($this->editingProductId)
            : null;

        $brandService->upsertProduct($this->brand, [
            'type' => $validated['productType'],
            'name' => $validated['productName'],
            'sku_or_code' => $validated['productSku'] ?: null,
            'category' => $validated['productCategory'] ?: null,
            'short_description' => $validated['productShortDescription'] ?: null,
            'description' => $validated['productDescription'] ?: null,
            'price' => $validated['productPrice'] !== '' ? $validated['productPrice'] : null,
            'currency' => strtoupper($validated['productCurrency']),
            'url' => $validated['productUrl'] ?: null,
            'key_features' => $this->splitLines($validated['productKeyFeatures'] ?? ''),
            'target_benefits' => $this->splitLines($validated['productTargetBenefits'] ?? ''),
            'is_active' => $validated['productIsActive'],
        ], $product, auth()->user());

        $this->resetProductForm();
        $this->dispatch('toast', type: 'success', message: 'Product / service saved.');
    }

    public function deleteProduct(int $productId, BrandService $brandService): void
    {
        Gate::authorize('update', $this->brand);
        $product = BrandProduct::forBrand($this->brand)->findOrFail($productId);
        $brandService->deleteProduct($product, auth()->user());

        $this->dispatch('toast', type: 'success', message: 'Product / service removed.');
    }

    public function openGuidelineForm(?int $guidelineId = null): void
    {
        Gate::authorize('update', $this->brand);
        $this->resetGuidelineForm();

        if ($guidelineId) {
            $guideline = BrandGuideline::forBrand($this->brand)->findOrFail($guidelineId);
            $this->editingGuidelineId = $guideline->id;
            $this->guidelineCategory = $guideline->category;
            $this->guidelineTitle = $guideline->title;
            $this->guidelineContent = $guideline->content;
            $this->guidelineDoRules = implode("\n", $guideline->do_rules ?? []);
            $this->guidelineDontRules = implode("\n", $guideline->dont_rules ?? []);
            $this->guidelinePriority = $guideline->priority;
            $this->guidelineIsActive = $guideline->is_active;
        }

        $this->showGuidelineForm = true;
    }

    public function saveGuideline(BrandService $brandService): void
    {
        Gate::authorize('update', $this->brand);

        $validated = $this->validate([
            'guidelineCategory' => ['required', 'in:voice,visual,messaging,compliance,hashtag,general'],
            'guidelineTitle' => ['required', 'string', 'max:255'],
            'guidelineContent' => ['required', 'string', 'max:5000'],
            'guidelineDoRules' => ['nullable', 'string', 'max:3000'],
            'guidelineDontRules' => ['nullable', 'string', 'max:3000'],
            'guidelinePriority' => ['required', 'integer', 'min:1', 'max:100'],
            'guidelineIsActive' => ['boolean'],
        ]);

        $guideline = $this->editingGuidelineId
            ? BrandGuideline::forBrand($this->brand)->findOrFail($this->editingGuidelineId)
            : null;

        $brandService->upsertGuideline($this->brand, [
            'category' => $validated['guidelineCategory'],
            'title' => $validated['guidelineTitle'],
            'content' => $validated['guidelineContent'],
            'do_rules' => $this->splitLines($validated['guidelineDoRules'] ?? ''),
            'dont_rules' => $this->splitLines($validated['guidelineDontRules'] ?? ''),
            'priority' => $validated['guidelinePriority'],
            'is_active' => $validated['guidelineIsActive'],
        ], $guideline, auth()->user());

        $this->resetGuidelineForm();
        $this->dispatch('toast', type: 'success', message: 'Brand guideline saved.');
    }

    public function deleteGuideline(int $guidelineId, BrandService $brandService): void
    {
        Gate::authorize('update', $this->brand);
        $guideline = BrandGuideline::forBrand($this->brand)->findOrFail($guidelineId);
        $brandService->deleteGuideline($guideline, auth()->user());

        $this->dispatch('toast', type: 'success', message: 'Brand guideline removed.');
    }

    public function resetProductForm(): void
    {
        $this->reset([
            'editingProductId', 'showProductForm', 'productName', 'productSku',
            'productCategory', 'productShortDescription', 'productDescription',
            'productPrice', 'productUrl', 'productKeyFeatures', 'productTargetBenefits',
        ]);
        $this->productType = 'product';
        $this->productCurrency = 'USD';
        $this->productIsActive = true;
    }

    public function resetGuidelineForm(): void
    {
        $this->reset([
            'editingGuidelineId', 'showGuidelineForm', 'guidelineTitle',
            'guidelineContent', 'guidelineDoRules', 'guidelineDontRules',
        ]);
        $this->guidelineCategory = 'voice';
        $this->guidelinePriority = 10;
        $this->guidelineIsActive = true;
    }

    /**
     * @return list<string>
     */
    protected function splitLines(string $value): array
    {
        return array_values(array_filter(array_map(
            static fn (string $line): string => trim($line),
            preg_split('/\r\n|\r|\n/', $value) ?: []
        )));
    }

    public function render()
    {
        return view('livewire.brands.brand-knowledge-manager', [
            'products' => BrandProduct::forBrand($this->brand)->orderBy('sort_order')->orderBy('name')->get(),
            'guidelines' => BrandGuideline::forBrand($this->brand)->orderBy('priority')->orderBy('title')->get(),
        ]);
    }
}
