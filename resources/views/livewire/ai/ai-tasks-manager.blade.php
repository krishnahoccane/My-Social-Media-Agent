<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex flex-wrap gap-2">
            <select wire:model.live="selectedBrandId" class="form-select form-select-sm" style="width: 220px;">
                <option value="">All Brands</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="statusFilter" class="form-select form-select-sm" style="width: 180px;">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        <button type="button" wire:click="$toggle('showCreateForm')" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="plus"></i> New AI Task
        </button>
    </div>

    @if ($showCreateForm)
        <x-ui.card title="Create AI Task" class="mb-4">
            <form wire:submit="createTask" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Task Type</label>
                    <input type="text" wire:model="taskType" class="form-control">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-medium">Title</label>
                    <input type="text" wire:model="title" class="form-control @error('title') is-invalid @enderror">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Priority</label>
                    <select wire:model="priority" class="form-select">
                        @foreach ($priorities as $prio)
                            <option value="{{ $prio->value }}">{{ $prio->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">Description</label>
                    <textarea wire:model="description" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <button type="button" wire:click="$set('showCreateForm', false)" class="btn btn-sm btn-outline-secondary">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Queue Task</button>
                </div>
            </form>
        </x-ui.card>
    @endif

    @if ($tasks->isEmpty())
        <x-ui.empty-state
            icon="check-square"
            title="No AI tasks yet"
            description="Draft tasks created by you or the Marketing Manager agent will appear here."
        />
    @else
        <x-ui.card>
            <x-ui.table :headers="['Title', 'Brand', 'Priority', 'Status', 'Agent', 'Created']">
                @foreach ($tasks as $task)
                    <tr>
                        <td>
                            <div class="fw-medium small">{{ $task->title }}</div>
                            @if ($task->description)
                                <div class="text-body-secondary" style="font-size: 0.78rem;">{{ \Illuminate\Support\Str::limit($task->description, 90) }}</div>
                            @endif
                        </td>
                        <td class="small">{{ $task->brand?->name ?? 'Organization' }}</td>
                        <td><span class="badge {{ $task->priority->badgeClass() }}">{{ $task->priority->label() }}</span></td>
                        <td><span class="badge {{ $task->status->badgeClass() }}">{{ $task->status->label() }}</span></td>
                        <td class="small text-body-secondary">{{ $task->assigned_agent }}</td>
                        <td class="small text-body-secondary">{{ $task->created_at?->diffForHumans() }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
