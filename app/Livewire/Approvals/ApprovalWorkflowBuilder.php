<?php

namespace App\Livewire\Approvals;

use App\Enums\OrganizationRole;
use App\Models\ApprovalWorkflow;
use App\Models\Brand;
use App\Models\Organization;
use App\Services\Approval\ApprovalWorkflowService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ApprovalWorkflowBuilder extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $name = '';
    public string $description = '';
    public bool $isDefault = false;
    public bool $allowSelfApproval = false;
    public bool $requiresClientApproval = false;

    /** @var list<array<string, mixed>> */
    public array $stages = [];

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->resetStageDefaults();
    }

    protected function resetStageDefaults(): void
    {
        $this->stages = [[
            'name' => 'Brand Manager Approval',
            'execution_mode' => 'sequential',
            'approval_rule' => 'any_one',
            'batch_window' => 'initial_approval',
            'deadline_hours' => 48,
            'is_client_stage' => false,
            'assigned_roles' => [OrganizationRole::Owner->value, OrganizationRole::Admin->value],
        ]];
    }

    public function addStage(): void
    {
        $this->stages[] = [
            'name' => 'Stage ' . (count($this->stages) + 1),
            'execution_mode' => 'sequential',
            'approval_rule' => 'all',
            'batch_window' => 'finalization',
            'deadline_hours' => 24,
            'is_client_stage' => false,
            'assigned_roles' => [OrganizationRole::Admin->value],
        ];
    }

    public function removeStage(int $index): void
    {
        if (count($this->stages) <= 1) {
            return;
        }
        array_splice($this->stages, $index, 1);
    }

    public function createWorkflow(ApprovalWorkflowService $workflowService): void
    {
        $role = auth()->user()->roleInOrganization($this->organization);
        abort_if(! $role || ! $role->canManageOrganization(), 403);

        $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'stages' => ['required', 'array', 'min:1'],
            'stages.*.name' => ['required', 'string', 'max:120'],
        ]);

        $brand = $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;

        $workflowService->createWorkflow($this->organization, $brand, [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'is_active' => true,
            'is_default' => $this->isDefault,
            'allow_self_approval' => $this->allowSelfApproval,
            'requires_client_approval' => $this->requiresClientApproval,
        ], $this->stages, auth()->user());

        $this->name = '';
        $this->description = '';
        $this->isDefault = false;
        $this->resetStageDefaults();

        $this->dispatch('toast', type: 'success', message: 'Approval workflow created.');
    }

    public function toggleActive(int $workflowId): void
    {
        $workflow = ApprovalWorkflow::forOrganization($this->organization)->findOrFail($workflowId);
        Gate::authorize('manage', $workflow);

        $workflow->update(['is_active' => ! $workflow->is_active]);
    }

    public function render()
    {
        $workflows = ApprovalWorkflow::forOrganization($this->organization)
            ->with(['stages', 'brand'])
            ->latest('id')
            ->get();

        return view('livewire.approvals.approval-workflow-builder', [
            'workflows' => $workflows,
            'roles' => OrganizationRole::cases(),
        ]);
    }
}
