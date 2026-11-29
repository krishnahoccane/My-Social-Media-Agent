<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <ul class="nav nav-pills">
            <li class="nav-item">
                <button type="button" wire:click="setTab('products')" class="nav-link {{ $activeTab === 'products' ? 'active' : '' }}">
                    Products & Services ({{ $products->count() }})
                </button>
            </li>
            <li class="nav-item">
                <button type="button" wire:click="setTab('guidelines')" class="nav-link {{ $activeTab === 'guidelines' ? 'active' : '' }}">
                    Brand Guidelines ({{ $guidelines->count() }})
                </button>
            </li>
        </ul>

        @can('update', $brand)
            @if ($activeTab === 'products')
                <button type="button" wire:click="openProductForm" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                    <i data-lucide="plus"></i> Add Product / Service
                </button>
            @else
                <button type="button" wire:click="openGuidelineForm" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                    <i data-lucide="plus"></i> Add Guideline
                </button>
            @endif
        @endcan
    </div>

    <div wire:loading.delay class="mb-3">
        <x-ui.skeleton :lines="2" />
    </div>

    @if ($activeTab === 'products')
        @if ($showProductForm)
            <div class="border rounded p-3 mb-4 bg-body-tertiary">
                <h4 class="h6 fw-semibold mb-3">{{ $editingProductId ? 'Edit Product / Service' : 'New Product / Service' }}</h4>
                <form wire:submit="saveProduct" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Type</label>
                        <select wire:model="productType" class="form-select">
                            <option value="product">Product</option>
                            <option value="service">Service</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-medium">Name</label>
                        <input type="text" wire:model="productName" class="form-control @error('productName') is-invalid @enderror">
                        @error('productName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Category</label>
                        <input type="text" wire:model="productCategory" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">SKU / Code</label>
                        <input type="text" wire:model="productSku" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Price</label>
                        <input type="number" step="0.01" wire:model="productPrice" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Currency</label>
                        <input type="text" maxlength="3" wire:model="productCurrency" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">URL</label>
                        <input type="url" wire:model="productUrl" class="form-control @error('productUrl') is-invalid @enderror">
                        @error('productUrl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-medium">Short Description</label>
                        <input type="text" wire:model="productShortDescription" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Key Features (one per line)</label>
                        <textarea wire:model="productKeyFeatures" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Target Benefits (one per line)</label>
                        <textarea wire:model="productTargetBenefits" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="button" wire:click="resetProductForm" class="btn btn-sm btn-outline-secondary">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Save</button>
                    </div>
                </form>
            </div>
        @endif

        @if ($products->isEmpty())
            <x-ui.empty-state
                icon="package"
                title="No products or services yet"
                description="Add products or services so AI agents understand what this brand offers."
            />
        @else
            <x-ui.table :headers="['Name', 'Type', 'Category', 'Price', 'Status', 'Actions']">
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $product->name }}</div>
                            @if ($product->short_description)
                                <div class="text-body-secondary small">{{ $product->short_description }}</div>
                            @endif
                        </td>
                        <td><span class="badge text-bg-secondary text-capitalize">{{ $product->type }}</span></td>
                        <td class="text-body-secondary small">{{ $product->category ?? '—' }}</td>
                        <td class="small">{{ $product->price !== null ? $product->currency . ' ' . number_format((float) $product->price, 2) : '—' }}</td>
                        <td>
                            <span class="badge {{ $product->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            @can('update', $brand)
                                <div class="d-flex gap-1">
                                    <button type="button" wire:click="openProductForm({{ $product->id }})" class="btn btn-sm btn-outline-secondary">Edit</button>
                                    <button type="button" wire:click="deleteProduct({{ $product->id }})" class="btn btn-sm btn-outline-danger">Delete</button>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    @else
        @if ($showGuidelineForm)
            <div class="border rounded p-3 mb-4 bg-body-tertiary">
                <h4 class="h6 fw-semibold mb-3">{{ $editingGuidelineId ? 'Edit Guideline' : 'New Brand Guideline' }}</h4>
                <form wire:submit="saveGuideline" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Category</label>
                        <select wire:model="guidelineCategory" class="form-select">
                            <option value="voice">Voice & Tone</option>
                            <option value="visual">Visual Identity</option>
                            <option value="messaging">Messaging Pillars</option>
                            <option value="compliance">Compliance & Legal</option>
                            <option value="hashtag">Hashtags & Keywords</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Title</label>
                        <input type="text" wire:model="guidelineTitle" class="form-control @error('guidelineTitle') is-invalid @enderror">
                        @error('guidelineTitle') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Priority</label>
                        <input type="number" min="1" max="100" wire:model="guidelinePriority" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-medium">Guideline Details</label>
                        <textarea wire:model="guidelineContent" rows="3" class="form-control @error('guidelineContent') is-invalid @enderror"></textarea>
                        @error('guidelineContent') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Do Rules (one per line)</label>
                        <textarea wire:model="guidelineDoRules" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Don't Rules (one per line)</label>
                        <textarea wire:model="guidelineDontRules" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="button" wire:click="resetGuidelineForm" class="btn btn-sm btn-outline-secondary">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Save</button>
                    </div>
                </form>
            </div>
        @endif

        @if ($guidelines->isEmpty())
            <x-ui.empty-state
                icon="book-open"
                title="No brand guidelines yet"
                description="Document voice, compliance, visual, and messaging rules for this brand."
            />
        @else
            <div class="d-flex flex-column gap-3">
                @foreach ($guidelines as $guideline)
                    <div class="border rounded p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="badge text-bg-primary text-capitalize me-2">{{ $guideline->category }}</span>
                                <span class="fw-semibold">{{ $guideline->title }}</span>
                            </div>
                            @can('update', $brand)
                                <div class="d-flex gap-1">
                                    <button type="button" wire:click="openGuidelineForm({{ $guideline->id }})" class="btn btn-sm btn-outline-secondary">Edit</button>
                                    <button type="button" wire:click="deleteGuideline({{ $guideline->id }})" class="btn btn-sm btn-outline-danger">Delete</button>
                                </div>
                            @endcan
                        </div>
                        <p class="small text-body-secondary mb-0">{{ $guideline->content }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
