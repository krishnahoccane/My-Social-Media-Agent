<?php

namespace App\Livewire\AI;

use App\Enums\AiTaskPriority;
use App\Enums\AiTaskStatus;
use App\Models\AiTask;
use App\Models\Brand;
use App\Models\Organization;
use App\Services\AI\AITaskService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AiTasksManager extends Component
{
    public Organization $organization;
    public ?int $selectedBrandId = null;
    public string $statusFilter = '';

    public bool $showCreateForm = false;
    public string $taskType = 'strategy_draft';
    public string $title = '';
    public string $description = '';
    public string $priority = 'medium';

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->selectedBrandId = $tenantContext->currentBrand($user)?->id;
    }

    public function createTask(AITaskService $taskService): void
    {
        $brand = $this->selectedBrandId
            ? Brand::forOrganization($this->organization)->findOrFail($this->selectedBrandId)
            : null;

        if ($brand) {
            Gate::authorize('update', $brand);
        }

        $validated = $this->validate([
            'taskType' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::in(array_column(AiTaskPriority::cases(), 'value'))],
        ]);

        $taskService->createTask($this->organization, $brand, auth()->user(), [
            'task_type' => $validated['taskType'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'priority' => $validated['priority'],
        ]);

        $this->reset(['showCreateForm', 'title', 'description']);
        $this->taskType = 'strategy_draft';
        $this->priority = 'medium';
        $this->dispatch('toast', type: 'success', message: 'AI task queued for execution.');
    }

    public function render()
    {
        $brands = Brand::forOrganization($this->organization)->orderBy('name')->get();

        $tasks = AiTask::forOrganization($this->organization)
            ->with('brand')
            ->when($this->selectedBrandId, fn ($q) => $q->where('brand_id', $this->selectedBrandId))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('id')
            ->limit(50)
            ->get();

        return view('livewire.ai.ai-tasks-manager', [
            'brands' => $brands,
            'tasks' => $tasks,
            'statuses' => AiTaskStatus::cases(),
            'priorities' => AiTaskPriority::cases(),
        ]);
    }
}
