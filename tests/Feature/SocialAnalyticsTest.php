<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\PublishingDestinationStatus;
use App\Enums\PublishingJobStatus;
use App\Enums\SocialPlatform;
use App\Models\AiProvider;
use App\Models\ApprovalSubmission;
use App\Models\ApprovalSubmissionSnapshot;
use App\Models\ApprovalWorkflow;
use App\Models\SocialAccount;
use App\Models\SocialAnalyticsReport;
use App\Models\SocialAnalyticsReportSchedule;
use App\Models\SocialAudienceSnapshot;
use App\Models\SocialPostAnalytics;
use App\Models\SocialPublishingDestination;
use App\Models\SocialPublishingJob;
use App\Models\User;
use App\Services\Analytics\PerformanceInsightService;
use App\Services\Analytics\SocialAnalyticsAggregationService;
use App\Services\Analytics\SocialAnalyticsMetricRegistry;
use App\Services\Analytics\SocialAnalyticsSyncService;
use App\Services\Brand\BrandService;
use App\Services\Context\TenantContext;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_metric_registry_and_instagram_and_x_sync_preserve_null_unsupported_metrics(): void
    {
        $registry = app(SocialAnalyticsMetricRegistry::class);
        $this->assertEquals(5.0, $registry->calculateEngagementRateByReach(50, 1000));
        $this->assertNull($registry->calculateEngagementRateByReach(50, 0));
        $this->assertNull($registry->calculateEngagementRateByImpressions(null, 1000));

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Analytics Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Prism', 'timezone' => 'UTC'], $user);

        $igAccount = SocialAccount::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'platform' => SocialPlatform::Instagram->value,
            'account_name' => 'Prism IG',
            'platform_account_id' => 'ig_101',
            'access_token' => 'ig-token',
            'status' => ConnectionStatus::Connected->value,
            'is_active' => true,
        ]);

        // Seed a published destination so post analytics sync runs
        $wf = ApprovalWorkflow::create(['organization_id' => $org->id, 'brand_id' => $brand->id, 'name' => 'WF']);
        $sub = ApprovalSubmission::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'approval_workflow_id' => $wf->id,
            'title' => 'IG Reel',
            'platform' => 'instagram',
            'content_format' => 'reel',
            'status' => 'approved',
        ]);
        $snap = ApprovalSubmissionSnapshot::create([
            'approval_submission_id' => $sub->id,
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'version_number' => 1,
            'title' => 'IG Reel',
            'platform' => 'instagram',
            'content_format' => 'reel',
            'caption' => 'Watch this',
            'created_at' => now(),
        ]);
        $job = SocialPublishingJob::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'approval_submission_id' => $sub->id,
            'approval_submission_snapshot_id' => $snap->id,
            'idempotency_key' => 'k1',
            'status' => PublishingJobStatus::Published->value,
            'scheduled_at_utc' => now(),
        ]);
        SocialPublishingDestination::create([
            'social_publishing_job_id' => $job->id,
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'social_account_id' => $igAccount->id,
            'platform' => 'instagram',
            'idempotency_key' => 'd1',
            'status' => PublishingDestinationStatus::Published->value,
            'payload_json' => ['caption' => 'Watch this'],
            'scheduled_at_utc' => now(),
            'platform_post_id' => 'ig_media_555',
            'published_at' => now(),
        ]);

        // Seed previous day audience snapshot to verify net_change
        SocialAudienceSnapshot::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'social_account_id' => $igAccount->id,
            'platform' => 'instagram',
            'snapshot_date' => now()->subDay()->toDateString(),
            'followers_count' => 1200,
            'retrieved_at' => now()->subDay(),
        ]);

        Http::fake([
            'graph.facebook.com/v21.0/ig_101?*' => Http::response(['followers_count' => 1250], 200),
            'graph.facebook.com/v21.0/ig_101/insights*' => Http::response([
                'data' => [
                    ['name' => 'reach', 'values' => [['value' => 800, 'end_time' => now()->toIso8601String()]]],
                    ['name' => 'views', 'values' => [['value' => 950, 'end_time' => now()->toIso8601String()]]],
                ],
            ], 200),
            'graph.facebook.com/v21.0/ig_media_555/insights*' => Http::response([
                'data' => [
                    ['name' => 'reach', 'values' => [['value' => 500]]],
                    ['name' => 'views', 'values' => [['value' => 620]]],
                    ['name' => 'likes', 'values' => [['value' => 40]]],
                    ['name' => 'comments', 'values' => [['value' => 5]]],
                    ['name' => 'shares', 'values' => [['value' => 3]]],
                    ['name' => 'saved', 'values' => [['value' => 2]]],
                ],
            ], 200),
        ]);

        $sync = app(SocialAnalyticsSyncService::class)->syncAccount($igAccount, now()->subDays(2), now());
        $this->assertEquals('completed', $sync->status);

        $postAnalytics = SocialPostAnalytics::where('platform_post_id', 'ig_media_555')->firstOrFail();
        $this->assertEquals(50, $postAnalytics->engagements);
        $this->assertEquals(10.0, $postAnalytics->engagement_rate_by_reach);
        // Impressions is unsupported on IG v21.0 -> MUST remain null, NOT 0
        $this->assertNull($postAnalytics->impressions);
        $this->assertNull($postAnalytics->engagement_rate_by_impressions);

        $latestAud = SocialAudienceSnapshot::where('social_account_id', $igAccount->id)
            ->orderByDesc('snapshot_date')
            ->firstOrFail();
        $this->assertEquals(1250, $latestAud->followers_count);
        $this->assertEquals(50, $latestAud->net_change);
    }

    public function test_dashboard_reports_exports_schedules_and_ai_insights_with_isolation(): void
    {
        $userA = User::factory()->create();
        $orgA = app(OrganizationService::class)->createOrganization($userA, ['name' => 'Org A']);
        $brandA = app(BrandService::class)->createBrand($orgA, ['name' => 'Brand A', 'timezone' => 'UTC'], $userA);
        app(TenantContext::class)->switchOrganization($userA, $orgA);
        app(TenantContext::class)->switchBrand($userA, $brandA);

        $userB = User::factory()->create();
        $orgB = app(OrganizationService::class)->createOrganization($userB, ['name' => 'Org B']);
        $brandB = app(BrandService::class)->createBrand($orgB, ['name' => 'Brand B', 'timezone' => 'UTC'], $userB);

        $accA = SocialAccount::create([
            'organization_id' => $orgA->id,
            'brand_id' => $brandA->id,
            'platform' => SocialPlatform::LinkedIn->value,
            'account_name' => 'Brand A LinkedIn',
            'platform_account_id' => 'urn:li:organization:1',
            'access_token' => 'tok',
            'status' => ConnectionStatus::Connected->value,
        ]);

        SocialPostAnalytics::create([
            'organization_id' => $orgA->id,
            'brand_id' => $brandA->id,
            'social_account_id' => $accA->id,
            'platform' => 'linkedin',
            'platform_post_id' => 'urn:li:share:100',
            'campaign_name' => 'Q2 Thought Leadership',
            'published_at' => now()->subDay(),
            'impressions' => 2000,
            'engagements' => 100,
            'engagement_rate_by_impressions' => 5.0,
            'retrieved_at' => now(),
        ]);

        $overview = app(SocialAnalyticsAggregationService::class)->buildOverview($orgA, $brandA, now()->subDays(7), now());
        $this->assertEquals(100, $overview['total_engagements']);
        $this->assertEquals(2000, $overview['total_impressions']);
        $this->assertNull($overview['total_reach']); // Never fabricated as 0!

        // Dashboard & platform matrix routes
        $this->actingAs($userA)->get(route('analytics.index'))->assertOk()->assertSee('Unavailable');
        $this->actingAs($userA)->get(route('analytics.platforms'))->assertOk()->assertSee('Platform Analytics Capability Matrix');
        $this->actingAs($userA)->get(route('analytics.reports'))->assertOk();

        // Create report + export CSV + print PDF + IDOR protection
        $this->actingAs($userA)->post(route('analytics.reports.create'), [
            'title' => 'Brand A Weekly',
            'report_type' => 'weekly',
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
        ])->assertRedirect();

        $report = SocialAnalyticsReport::firstOrFail();
        $this->actingAs($userA)->get(route('analytics.reports.csv', $report))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->actingAs($userA)->get(route('analytics.reports.print', $report))->assertOk()->assertSee('Brand A Weekly');
        $this->actingAs($userB)->get(route('analytics.reports.csv', $report))->assertForbidden();

        // Scheduled report deduplication
        SocialAnalyticsReportSchedule::create([
            'organization_id' => $orgA->id,
            'brand_id' => $brandA->id,
            'name' => 'Weekly Digest',
            'frequency' => 'weekly',
            'recipients' => [$userA->id],
            'timezone' => 'UTC',
            'is_enabled' => true,
        ]);

        $this->artisan('analytics:send-reports')->assertExitCode(0);
        $this->artisan('analytics:send-reports')->assertExitCode(0);
        $this->assertEquals(2, SocialAnalyticsReport::count()); // 1 manual + 1 scheduled (deduplicated)

        // Advisory AI insights
        AiProvider::create([
            'name' => 'Gemini',
            'driver' => 'gemini',
            'api_key' => 'key',
            'default_model' => 'gemini-2.5-flash',
            'is_active' => true,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'summary_text' => 'LinkedIn impressions averaged 2,000 across 1 post.',
                        'recommendations' => [[
                            'observation' => 'Small sample size (1 post)',
                            'supporting_metrics' => '2,000 impressions, 100 engagements',
                            'suggested_action' => 'Publish 3-5 more posts before optimizing timing.',
                            'confidence' => 'low',
                        ]],
                        'data_limitations' => ['Reach is unavailable for LinkedIn.'],
                    ])]]],
                ]],
                'usageMetadata' => ['promptTokenCount' => 40, 'candidatesTokenCount' => 30, 'totalTokenCount' => 70],
            ], 200),
        ]);

        $insight = app(PerformanceInsightService::class)->generateInsights($brandA, now()->subDays(7), now(), $userA);
        $this->assertTrue($insight->is_advisory_only);
    }
}
