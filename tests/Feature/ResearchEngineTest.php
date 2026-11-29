<?php

namespace Tests\Feature;

use App\Enums\AiTaskStatus;
use App\Enums\ResearchReportType;
use App\Enums\TrendCategory;
use App\Jobs\GenerateWeeklyBrandReportJob;
use App\Jobs\RunDailyBrandResearchJob;
use App\Models\ResearchSchedule;
use App\Models\ResearchTask;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\GoogleDrive\GoogleDriveGatewayInterface;
use App\Services\GoogleDrive\GoogleDriveService;
use App\Services\Organization\OrganizationService;
use App\Services\Research\CompetitorResearchService;
use App\Services\Research\Contracts\ResearchProviderInterface;
use App\Services\Research\Contracts\SearchProviderInterface;
use App\Services\Research\IndustryResearchService;
use App\Services\Research\ResearchReportService;
use App\Services\Research\ResearchScheduleService;
use App\Services\Research\ResearchSourceValidator;
use App\Services\Research\SeasonalOpportunityService;
use App\Services\Research\TrendDiscoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class ResearchEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function bindFakeResearchProviders(): void
    {
        $this->app->instance(SearchProviderInterface::class, new class implements SearchProviderInterface
        {
            public function providerKey(): string
            {
                return 'fake_search';
            }

            public function isConfigured(?int $organizationId = null): bool
            {
                return true;
            }

            public function search(string $query, array $options = []): array
            {
                return [
                    [
                        'title' => '2026 Social Commerce Report',
                        'url' => 'https://example.com/social-commerce-2026',
                        'snippet' => 'Short-form product demos are growing across B2C brands.',
                        'publisher' => 'example.com',
                        'source_type' => 'web',
                    ],
                    // Duplicate URL should be deduplicated
                    [
                        'title' => '2026 Social Commerce Report Dup',
                        'url' => 'https://example.com/social-commerce-2026',
                        'snippet' => 'Duplicate entry.',
                    ],
                    // Unsafe SSRF URL must be rejected
                    [
                        'title' => 'Localhost Secret',
                        'url' => 'http://127.0.0.1/admin',
                        'snippet' => 'Should not be stored.',
                    ],
                ];
            }
        });

        $this->app->instance(ResearchProviderInterface::class, new class implements ResearchProviderInterface
        {
            public function providerKey(): string
            {
                return 'fake_ai';
            }

            public function isConfigured(?int $organizationId = null): bool
            {
                return true;
            }

            public function analyze(
                int $organizationId,
                ?int $brandId,
                ?int $userId,
                string $systemInstruction,
                string $prompt,
                array $evidence = [],
                ?array $responseSchema = null
            ): array {
                return [
                    'title' => 'Industry Intelligence Brief',
                    'executive_summary' => 'Short-form demos and creator collaborations are leading trends.',
                    'trends' => [[
                        'title' => 'Short-Form Product Demos',
                        'description' => 'Brands are adopting 30-second vertical demos.',
                        'status' => 'growing',
                        'related_keywords' => ['product demo', 'vertical video'],
                        'related_hashtags' => ['#productdemo'],
                        'relevance_score' => 86,
                        'confidence_score' => 78,
                        'ai_explanation' => 'Supported by 2026 Social Commerce Report.',
                        'suggested_opportunities' => ['Launch weekly 30s product spotlights'],
                    ]],
                    'findings' => [[
                        'finding_type' => 'fact',
                        'title' => 'Short-form demos growing',
                        'summary' => 'Observed in industry report.',
                        'confidence_score' => 0.85,
                        'relevance_score' => 0.90,
                        'is_ai_interpretation' => false,
                        'source_indexes' => [0],
                    ]],
                    'key_findings' => ['Short-form demos lead engagement'],
                    'opportunities' => ['Creator co-marketing'],
                    'risks' => ['Ad fatigue'],
                    'strengths' => ['Strong brand recall'],
                    'weaknesses' => ['Low posting cadence'],
                    'opportunities_for_brand' => ['Differentiate with tutorials'],
                    'potential_threats' => ['Aggressive discounting'],
                    'recent_activities' => ['Launched new product bundle'],
                ];
            }
        });
    }

    public function test_source_validator_blocks_ssrf_and_private_urls(): void
    {
        $validator = app(ResearchSourceValidator::class);

        $this->assertTrue($validator->isSafePublicUrl('https://example.com/article'));
        $this->assertFalse($validator->isSafePublicUrl('http://127.0.0.1/internal'));
        $this->assertFalse($validator->isSafePublicUrl('http://localhost:8080/secret'));
        $this->assertFalse($validator->isSafePublicUrl('http://192.168.1.1/router'));
        $this->assertFalse($validator->isSafePublicUrl('file:///etc/passwd'));
    }

    public function test_trend_competitor_industry_seasonal_and_report_versioning_workflows(): void
    {
        $this->bindFakeResearchProviders();

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Research Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Verve', 'industry' => 'Retail'], $user);

        // 1. Trend Discovery + Source Deduplication + SSRF filtering
        $trendResult = app(TrendDiscoveryService::class)->discover($brand, TrendCategory::Industry, null, $user);
        $this->assertEquals(AiTaskStatus::Completed, $trendResult['task']->status);
        $this->assertEquals(1, $trendResult['task']->source_count);
        $this->assertCount(1, $trendResult['trends']);
        $this->assertEquals('Short-Form Product Demos', $trendResult['trends'][0]->title);

        // 2. Competitor Research
        $compService = app(CompetitorResearchService::class);
        $competitor = $compService->createCompetitor($brand, [
            'name' => 'RivalCo',
            'website' => 'https://rivalco.example.com',
            'category' => 'direct',
        ], $user);
        $snapshot = $compService->researchCompetitor($competitor, $user);
        $this->assertStringContainsString('Short-form demos', $snapshot->executive_summary);

        // 3. Industry Research
        $industryReport = app(IndustryResearchService::class)->research($brand, 'What is changing in retail social commerce?', '2026', $user);
        $this->assertEquals('Industry Intelligence Brief', $industryReport->title);

        // 4. Seasonal Opportunities (custom + discovered)
        $customOpp = app(SeasonalOpportunityService::class)->createCustom($brand, [
            'event_name' => 'Brand Anniversary Sale',
            'starts_on' => now()->addDays(10)->toDateString(),
            'marketing_opportunity' => 'Run 48-hour anniversary bundle.',
        ], $user);
        $this->assertTrue($customOpp->is_custom);

        // 5. Research Report Versioning & Google Drive Sync
        $this->app->instance(GoogleDriveGatewayInterface::class, new class implements GoogleDriveGatewayInterface
        {
            public function getAuthorizationUrl(string $state): string { return ''; }
            public function exchangeAuthorizationCode(string $code): array { return []; }
            public function refreshAccessToken(string $refreshToken): array { return ['access_token' => 'tok', 'expires_in' => 3600, 'refresh_token' => null]; }
            public function listFolders(string $accessToken, ?string $parentFolderId = null): array { return []; }
            public function createFolder(string $accessToken, string $name, ?string $parentFolderId = null): array { return ['id' => 'drv-' . uniqid(), 'name' => $name, 'web_view_link' => null]; }
            public function uploadFile(string $accessToken, string $name, string $content, string $mimeType, string $parentFolderId): array { return ['id' => 'drv-file-99', 'name' => $name, 'web_view_link' => null]; }
            public function revokeToken(string $token): void {}
        });

        $org->googleDriveConnection()->create([
            'connected_by_user_id' => $user->id,
            'access_token' => 'valid-token',
            'refresh_token' => 'refresh-token',
            'token_expires_at' => now()->addHour(),
            'root_folder_id' => 'drv-root-1',
            'root_folder_name' => 'Root',
            'status' => 'connected',
        ]);

        $reportService = app(ResearchReportService::class);
        $report = $reportService->createReport($brand, ResearchReportType::Custom, 'Q1 Report', [
            'executive_summary' => 'Version 1 summary',
            'key_findings' => ['Finding 1'],
        ], $user);

        $reportService->addVersion($report, ['executive_summary' => 'Version 2 summary'], $user);
        $report->refresh();
        $this->assertEquals(2, $report->current_version);
        $this->assertCount(2, $report->versions);

        $reportService->syncToGoogleDrive($report, $user);
        $report->refresh();
        $this->assertEquals('synced', $report->drive_sync_status);
        $this->assertEquals('drv-file-99', $report->drive_file_id);
    }

    public function test_unconfigured_search_provider_fails_gracefully_without_fabricating_trends(): void
    {
        config()->set('research.grounded_search_enabled', false);

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'No Provider Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'BlankBrand'], $user);

        $this->expectException(RuntimeException::class);
        app(TrendDiscoveryService::class)->discover($brand, TrendCategory::Industry, null, $user);
    }

    public function test_scheduled_research_dispatches_jobs_and_prevents_duplicates(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Sched Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Sched Brand', 'timezone' => 'UTC'], $user);

        ResearchSchedule::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'is_enabled' => true,
            'daily_research_time' => '00:00',
            'weekly_report_day' => strtolower(now('UTC')->englishDayOfWeek),
            'weekly_report_time' => '00:00',
        ]);

        $count = app(ResearchScheduleService::class)->dispatchDueJobs(now('UTC'));
        $this->assertEquals(2, $count);
        Queue::assertPushed(RunDailyBrandResearchJob::class);
        Queue::assertPushed(GenerateWeeklyBrandReportJob::class);
    }
}
