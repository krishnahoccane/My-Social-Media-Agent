<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex flex-wrap gap-2">
            <select wire:model.live="selectedBrandId" class="form-select form-select-sm" style="width: 220px;">
                <option value="">Select Brand...</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="categoryFilter" class="form-select form-select-sm" style="width: 200px;">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                @endforeach
            </select>
        </div>

        @if ($selectedBrandId)
            <button type="button" wire:click="openForm" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                <i data-lucide="plus"></i> Add Memory
            </button>
        @endif
    </div>

    @if ($showForm)
        <x-ui.card title="{{ $editingMemoryId ? 'Edit Brand Memory' : 'Add Brand Memory' }}" class="mb-4">
            <form wire:submit="save" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small fw-medium">Category</label>
                    <select wire:model="category" class="form-select">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Confidence (0.1 - 1.0)</label>
                    <input type="number" step="0.05" min="0.1" max="1" wire:model="confidence" class="form-control">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input type="checkbox" id="memActive" wire:model="isActive" class="form-check-input">
                        <label for="memActive" class="form-check-label small">Active in AI context</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">Memory Content</label>
                    <textarea wire:model="content" rows="3" class="form-control @error('content') is-invalid @enderror" placeholder="e.g. Never use exclamation marks in LinkedIn thought leadership posts."></textarea>
                    @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <button type="button" wire:click="resetForm" class="btn btn-sm btn-outline-secondary">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Memory</button>
                </div>
            </form>
        </x-ui.card>
    @endif

    @if (! $selectedBrandId)
        <x-ui.empty-state
            icon="brain"
            title="Select a brand"
            description="Choose a brand above to view and manage its isolated persistent AI memories."
        />
    @elseif ($memories->isEmpty())
        <x-ui.empty-state
            icon="brain"
            title="No memories stored for this brand"
            description="Store validated business facts, preferences, campaign decisions, and restrictions."
        />
    @else
        <x-ui.card>
            <x-ui.table :headers="['Category', 'Memory', 'Confidence', 'Status', 'Actions']">
                @foreach ($memories as $memory)
                    <tr>
                        <td><span class="badge text-bg-primary">{{ $memory->category->label() }}</span></td>
                        <td class="small">{{ $memory->content }}</td>
                        <td class="small">{{ number_format((float) $memory->confidence * 100) }}%</td>
                        <td>
                            <button type="button" wire:click="toggleActive({{ $memory->id }})" class="btn btn-sm {{ $memory->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }}">
                                {{ $memory->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" wire:click="openForm({{ $memory->id }})" class="btn btn-sm btn-outline-secondary">Edit</button>
                                <button type="button" wire:click="deleteMemory({{ $memory->id }})" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
