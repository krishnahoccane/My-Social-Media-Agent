<?php

namespace App\Livewire\Publishing;

use App\Models\Organization;
use App\Models\SocialPublishingDestination;
use App\Services\Context\TenantContext;
use Livewire\Component;

class PublishingCalendar extends Component
{
    public Organization $organization;
    public ?int $brandId = null;
    public string $viewMode = 'list'; // month | week | day | list

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
    }

    public function render()
    {
        $destinations = SocialPublishingDestination::forOrganization($this->organization)
            ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId))
            ->with(['job.approvalSubmission', 'socialAccount', 'brand'])
            ->orderBy('scheduled_at_utc')
            ->limit(100)
            ->get();

        return view('livewire.publishing.publishing-calendar', [
            'destinations' => $destinations,
        ]);
    }
}
