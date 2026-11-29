<?php

namespace App\Livewire\Publishing;

use App\Enums\ConnectionStatus;
use App\Enums\PublishingDestinationStatus;
use App\Enums\PublishingJobStatus;
use App\Models\Organization;
use App\Models\SocialAccount;
use App\Models\SocialPublishingDestination;
use App\Models\SocialPublishingJob;
use App\Services\Context\TenantContext;
use Livewire\Component;

class PublishingDashboard extends Component
{
    public Organization $organization;
    public ?int $brandId = null;
    public string $scope = 'all';
    public string $statusFilter = '';
    public string $platformFilter = '';

    public function mount(TenantContext $tenantContext, string $scope = 'all'): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->scope = $scope;
    }

    public function render()
    {
        $baseDest = SocialPublishingDestination::forOrganization($this->organization)
            ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId));

        $metrics = [
            'scheduled' => (clone $baseDest)->where('status', PublishingDestinationStatus::Scheduled->value)->count(),
            'queued' => (clone $baseDest)->whereIn('status', [
                PublishingDestinationStatus::Queued->value,
                PublishingDestinationStatus::Publishing->value,
                PublishingDestinationStatus::AwaitingPlatformProcessing->value,
            ])->count(),
            'published_today' => (clone $baseDest)->where('status', PublishingDestinationStatus::Published->value)
                ->whereDate('published_at', today())->count(),
            'failed' => (clone $baseDest)->whereIn('status', [
                PublishingDestinationStatus::Failed->value,
                PublishingDestinationStatus::NeedsReconnection->value,
                PublishingDestinationStatus::Blocked->value,
            ])->count(),
            'needs_reconnect' => SocialAccount::where('organization_id', $this->organization->id)
                ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId))
                ->whereIn('status', [
                    ConnectionStatus::Expired->value,
                    ConnectionStatus::ReconnectRequired->value,
                    ConnectionStatus::PermissionRevoked->value,
                ])->count(),
        ];

        $jobs = SocialPublishingJob::forOrganization($this->organization)
            ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId))
            ->with(['brand', 'approvalSubmission', 'destinations.socialAccount'])
            ->when($this->scope === 'scheduled', fn ($q) => $q->where('status', PublishingJobStatus::Scheduled->value))
            ->when($this->scope === 'queue', fn ($q) => $q->whereIn('status', [
                PublishingJobStatus::Queued->value,
                PublishingJobStatus::Publishing->value,
                PublishingJobStatus::AwaitingPlatformProcessing->value,
            ]))
            ->when($this->scope === 'published', fn ($q) => $q->whereIn('status', [
                PublishingJobStatus::Published->value,
                PublishingJobStatus::PartiallyPublished->value,
            ]))
            ->when($this->scope === 'failed', fn ($q) => $q->whereIn('status', [
                PublishingJobStatus::Failed->value,
                PublishingJobStatus::Blocked->value,
                PublishingJobStatus::NeedsReconnection->value,
            ]))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('id')
            ->limit(50)
            ->get();

        return view('livewire.publishing.publishing-dashboard', [
            'metrics' => $metrics,
            'jobs' => $jobs,
        ]);
    }
}
