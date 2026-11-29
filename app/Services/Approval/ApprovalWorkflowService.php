<?php

namespace App\Services\Approval;

use App\Enums\OrganizationRole;
use App\Models\ApprovalSetting;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStage;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApprovalWorkflowService
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $stages
     */
    public function createWorkflow(Organization $organization, ?Brand $brand, array $attributes, array $stages, ?User $actor = null): ApprovalWorkflow
    {
        if (empty($stages)) {
            throw new InvalidArgumentException('An approval workflow must have at least one stage.');
        }

        return DB::transaction(function () use ($organization, $brand, $attributes, $stages, $actor): ApprovalWorkflow {
            if (! empty($attributes['is_default'])) {
                ApprovalWorkflow::where('organization_id', $organization->id)
                    ->where('brand_id', $brand?->id)
                    ->update(['is_default' => false]);
            }

            $workflow = ApprovalWorkflow::create([
                'organization_id' => $organization->id,
                'brand_id' => $brand?->id,
                'name' => (string) $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'is_active' => (bool) ($attributes['is_active'] ?? true),
                'is_default' => (bool) ($attributes['is_default'] ?? false),
                'allow_self_approval' => (bool) ($attributes['allow_self_approval'] ?? false),
                'requires_client_approval' => (bool) ($attributes['requires_client_approval'] ?? false),
                'revision_behavior' => (string) ($attributes['revision_behavior'] ?? 'restart_current_stage'),
                'created_by_user_id' => $actor?->id,
                'updated_by_user_id' => $actor?->id,
            ]);

            $this->syncStages($workflow, $stages);

            return $workflow->load('stages');
        });
    }

    /**
     * @param  list<array<string, mixed>>  $stages
     */
    public function syncStages(ApprovalWorkflow $workflow, array $stages): void
    {
        $workflow->stages()->delete();

        $order = 1;
        foreach ($stages as $stage) {
            $mode = in_array($stage['execution_mode'] ?? 'sequential', ['sequential', 'parallel'], true)
                ? $stage['execution_mode']
                : 'sequential';

            $rule = in_array($stage['approval_rule'] ?? 'all', ['all', 'any_one'], true)
                ? $stage['approval_rule']
                : 'all';

            ApprovalWorkflowStage::create([
                'approval_workflow_id' => $workflow->id,
                'stage_order' => $order++,
                'name' => (string) ($stage['name'] ?? 'Review Stage'),
                'execution_mode' => $mode,
                'approval_rule' => $rule,
                'batch_window' => $stage['batch_window'] ?? null,
                'deadline_hours' => isset($stage['deadline_hours']) && $stage['deadline_hours'] !== '' ? (int) $stage['deadline_hours'] : null,
                'is_client_stage' => (bool) ($stage['is_client_stage'] ?? false),
                'assigned_roles' => array_values((array) ($stage['assigned_roles'] ?? [])),
                'assigned_user_ids' => array_values(array_map('intval', (array) ($stage['assigned_user_ids'] ?? []))),
            ]);
        }
    }

    public function resolveWorkflowForBrand(Brand $brand, ?int $workflowId = null): ApprovalWorkflow
    {
        if ($workflowId) {
            $explicit = ApprovalWorkflow::forBrandOrOrgDefault($brand)
                ->where('is_active', true)
                ->with('stages')
                ->find($workflowId);

            if (! $explicit) {
                throw new InvalidArgumentException('Selected approval workflow is invalid or inactive for this brand.');
            }

            return $explicit;
        }

        $brandDefault = ApprovalWorkflow::where('organization_id', $brand->organization_id)
            ->where('brand_id', $brand->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->with('stages')
            ->first();

        if ($brandDefault) {
            return $brandDefault;
        }

        $orgDefault = ApprovalWorkflow::where('organization_id', $brand->organization_id)
            ->whereNull('brand_id')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->with('stages')
            ->first();

        if ($orgDefault) {
            return $orgDefault;
        }

        // Auto-provision a clean default single-stage Brand Manager approval workflow
        return $this->createWorkflow($brand->organization, $brand, [
            'name' => 'Default Brand Approval',
            'description' => 'Standard single-stage approval by organization Owner or Admin.',
            'is_active' => true,
            'is_default' => true,
            'allow_self_approval' => false,
        ], [[
            'name' => 'Brand Manager Approval',
            'execution_mode' => 'sequential',
            'approval_rule' => 'any_one',
            'batch_window' => 'initial_approval',
            'assigned_roles' => [OrganizationRole::Owner->value, OrganizationRole::Admin->value],
        ]]);
    }

    public function getOrCreateSettings(Brand $brand): ApprovalSetting
    {
        return ApprovalSetting::firstOrCreate(
            [
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
            ],
            [
                'required_fields_by_format' => [
                    'default' => ['caption'],
                    'carousel' => ['caption', 'carousel_slides'],
                    'reel' => ['caption', 'storyboard'],
                    'short_video' => ['caption', 'storyboard'],
                ],
                'invalidate_approval_on_edit' => true,
                'reminder_time' => '10:00',
                'reminder_frequency' => 'daily',
                'deadline_warning_hours' => 24,
                'enabled_channels' => ['in_app', 'email'],
                'reminder_roles' => [OrganizationRole::Owner->value, OrganizationRole::Admin->value],
            ]
        );
    }
}
