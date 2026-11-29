<?php

namespace App\Http\Controllers;

use App\Enums\ConnectionStatus;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\BrandTrend;
use App\Models\ResearchReport;
use App\Models\SeasonalOpportunity;
use App\Models\SocialAccount;
use App\Services\Context\TenantContext;
use App\Services\Installation\InstallationStatusService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        InstallationStatusService $installationStatus
    ): View {
        $user = $request->user();
        $organization = $tenantContext->currentOrganization($user);
        $activeBrand = $tenantContext->currentBrand($user);

        $brands = $organization
            ? Brand::forOrganization($organization)->orderBy('name')->get()
            : collect();

        $socialAccounts = $organization
            ? SocialAccount::where('organization_id', $organization->id)
                ->when($activeBrand, fn ($q) => $q->where('brand_id', $activeBrand->id))
                ->orderBy('platform')
                ->get()
            : collect();

        $driveConnection = $organization?->googleDriveConnection;

        $recentActivity = $organization
            ? ActivityLog::with(['user', 'brand'])
                ->where('organization_id', $organization->id)
                ->latest('created_at')
                ->limit(8)
                ->get()
            : collect();

        $recentTrends = $activeBrand
            ? BrandTrend::forBrand($activeBrand)->where('is_archived', false)->latest('id')->limit(4)->get()
            : collect();

        $upcomingOpportunities = $activeBrand
            ? SeasonalOpportunity::forBrand($activeBrand)->where('starts_on', '>=', now()->toDateString())->orderBy('starts_on')->limit(4)->get()
            : collect();

        $latestReports = $activeBrand
            ? ResearchReport::forBrand($activeBrand)->where('status', '!=', 'archived')->latest('id')->limit(4)->get()
            : collect();

        $stats = [
            'active_brands' => $brands->where('is_active', true)->count(),
            'total_brands' => $brands->count(),
            'connected_social_accounts' => $socialAccounts->where('status', ConnectionStatus::Connected)->count(),
            'total_social_accounts' => $socialAccounts->count(),
            'brand_products' => $activeBrand ? $activeBrand->products()->count() : 0,
            'brand_guidelines' => $activeBrand ? $activeBrand->guidelines()->count() : 0,
            'active_trends' => $activeBrand ? BrandTrend::forBrand($activeBrand)->where('is_archived', false)->count() : 0,
            'research_reports' => $activeBrand ? ResearchReport::forBrand($activeBrand)->where('status', '!=', 'archived')->count() : 0,
        ];

        return view('dashboard.index', [
            'organization' => $organization,
            'activeBrand' => $activeBrand,
            'brands' => $brands,
            'socialAccounts' => $socialAccounts,
            'driveConnection' => $driveConnection,
            'recentActivity' => $recentActivity,
            'recentTrends' => $recentTrends,
            'upcomingOpportunities' => $upcomingOpportunities,
            'latestReports' => $latestReports,
            'stats' => $stats,
            'smtpWarning' => $user->isSuperAdmin() ? $installationStatus->smtpWarning() : null,
        ]);
    }
}
