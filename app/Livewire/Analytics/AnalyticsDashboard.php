<?php

namespace App\Livewire\Analytics;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\SocialAccount;
use App\Models\SocialAnalyticsInsight;
use App\Models\SocialAudienceSnapshot;
use App\Models\SocialPostAnalytics;
use App\Services\Analytics\SocialAnalyticsAggregationService;
use App\Services\Analytics\SocialAnalyticsMetricRegistry;
use App\Services\Context\TenantContext;
use Carbon\Carbon;
use Livewire\Component;

class AnalyticsDashboard extends Component
{
    public Organization $organization;
    public ?int $brandId = null;
    public string $section = 'overview';
    public string $dateRange = '30d';
    public string $platformFilter = '';
    public string $sortBy = 'engagements';

    public function mount(TenantContext $tenantContext, string $section = 'overview'): void
    {
        $user = auth()->user();
        $org = $tenantContext->currentOrganization($user);
        abort_if(! $org, 404);

        $this->organization = $org;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->section = $section;
    }

    public function render(
        SocialAnalyticsAggregationService $aggregationService,
        SocialAnalyticsMetricRegistry $registry
    ) {
        $brand = $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
        $tz = $brand?->timezone ?: ($this->organization->timezone ?: 'UTC');
        $end = now($tz);
        $days = match ($this->dateRange) {
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };
        $start = $end->copy()->subDays($days);

        $overview = $aggregationService->buildOverview(
            $this->organization,
            $brand,
            $start,
            $end,
            $this->platformFilter ?: null
        );

        $allowedSort = in_array($this->sortBy, ['engagements', 'reach', 'impressions', 'views', 'likes', 'comments', 'shares'], true)
            ? $this->sortBy
            : 'engagements';

        $posts = SocialPostAnalytics::forOrganization($this->organization)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->when($this->platformFilter !== '', fn ($q) => $q->where('platform', $this->platformFilter))
            ->with(['socialAccount', 'calendarEntry'])
            ->orderByDesc($allowedSort)
            ->limit(25)
            ->get();

        $accounts = SocialAccount::where('organization_id', $this->organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->get();

        $audienceSnapshots = SocialAudienceSnapshot::where('organization_id', $this->organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->with('socialAccount')
            ->orderByDesc('snapshot_date')
            ->limit(20)
            ->get();

        $insights = $brand
            ? SocialAnalyticsInsight::where('brand_id', $brand->id)->latest('id')->limit(5)->get()
            : collect();

        return view('livewire.analytics.analytics-dashboard', [
            'brand' => $brand,
            'overview' => $overview,
            'posts' => $posts,
            'accounts' => $accounts,
            'audienceSnapshots' => $audienceSnapshots,
            'insights' => $insights,
            'capabilityMatrix' => $registry->capabilityMatrix(),
        ]);
    }
}
