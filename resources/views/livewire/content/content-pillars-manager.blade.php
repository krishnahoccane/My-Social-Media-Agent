<div>
    @if (! $brand)
        <x-empty-state icon="briefcase" title="No active brand selected" description="Select a brand to manage its content pillars." />
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-xs text-ink-400">Total active allocation:</span>
                <span class="badge {{ $allocation['is_valid'] ? 'badge-mint' : 'badge-amber' }}">{{ $allocation['total'] }}%</span>
            </div>
            <button type="button" wire:click="openForm" class="btn btn-primary btn-sm">
                <x-icon name="plus" class="size-3.5" /> Add pillar
            </button>
        </div>

        @if ($showForm)
            <div class="card card-pad mb-6">
                <h3 class="text-base font-semibold text-white mb-4">{{ $editingId ? 'Edit content pillar' : 'New content pillar' }}</h3>
                <form wire:submit="save" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Name</label>
                        <input type="text" wire:model="name" class="input">
                        @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Objective</label>
                        <select wire:model="objective" class="input">
                            @foreach ($objectives as $obj)
                                <option value="{{ $obj->value }}">{{ $obj->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Target allocation (%)</label>
                        <input type="number" min="0" max="100" wire:model="targetPercentage" class="input font-mono">
                    </div>
                    <div>
                        <label class="label">Target audience</label>
                        <input type="text" wire:model="targetAudience" class="input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Description</label>
                        <textarea wire:model="description" rows="2" class="input"></textarea>
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showForm', false)" class="btn btn-ghost btn-sm">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save pillar</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="card overflow-hidden">
            @if ($pillars->isEmpty())
                <div class="card-pad">
                    <x-empty-state icon="layers" title="No content pillars yet" description="Create pillars like Educational, Product Promotion, and Community Engagement." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Pillar</th>
                                <th>Objective</th>
                                <th>Allocation</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pillars as $pillar)
                                <tr>
                                    <td>
                                        <div class="font-medium text-white">{{ $pillar->name }}</div>
                                        @if ($pillar->description)
                                            <div class="text-[11px] text-ink-500">{{ \Illuminate\Support\Str::limit($pillar->description, 70) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-xs text-ink-300">{{ $pillar->objective->label() }}</td>
                                    <td class="font-mono text-white">{{ $pillar->target_percentage }}%</td>
                                    <td><span class="badge {{ $pillar->is_active ? 'badge-mint' : 'badge-ink' }}">{{ $pillar->is_active ? 'active' : 'inactive' }}</span></td>
                                    <td class="text-right">
                                        <button type="button" wire:click="openForm({{ $pillar->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                        <button type="button" wire:click="deletePillar({{ $pillar->id }})" class="btn btn-danger btn-sm">Delete</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
