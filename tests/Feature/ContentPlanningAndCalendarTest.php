<?php

namespace Tests\Feature;

use App\Enums\ContentFormat;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use App\Models\User;
use App\Services\AI\Agents\ContentPlanningAgent;
use App\Services\Brand\BrandService;
use App\Services\Content\BatchScheduleService;
use App\Services\Content\ContentCalendarService;
use App\Services\Content\ContentStrategyService;
use App\Services\GoogleDrive\GoogleDriveGatewayInterface;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class ContentPlanningAndCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_strategy_pillars_allocation_and_calendar_revisions_work(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Content Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Pulse', 'timezone' => 'UTC'], $user);

        $strategyService = app(ContentStrategyService::class);
        $p1 = $strategyService->upsertPillar($brand, ['name' => 'Educational', 'target_percentage' => 60], null, $user);
        $strategyService->upsertPillar($brand, ['name' => 'Product', 'target_percentage' => 40], null, $user);

        $validation = $strategyService->validatePillarAllocations($brand);
        $this->assertTrue($validation['is_valid']);
        $this->assertEquals(100, $validation['total']);

        $calendarService = app(ContentCalendarService::class);
        $entry = $calendarService->createEntry($brand, [
            'title' => 'How to scale social workflows',
            'platform' => SocialPlatform::LinkedIn->value,
            'content_format' => ContentFormat::Carousel->value,
            'content_pillar_id' => $p1->id,
            'planned_publish_date' => '2027-01-18',
            'planned_publish_time' => '10:00',
        ], $user);

        $this->assertEquals(1, $entry->revision_number);
        $this->assertEquals(ContentPlanningStatus::Planned, $entry->planning_status);

        $calendarService->rescheduleEntry($entry, '2027-01-20', '14:00', $user);
        $entry->refresh();
        $this->assertEquals(2, $entry->revision_number);
        $this->assertCount(2, $entry->revisions);

        $dup = $calendarService->duplicateEntry($entry, $user);
        $this->assertStringContainsString('(Copy)', $dup->title);

        // Unsupported format for YouTube must be rejected
        $this->expectException(InvalidArgumentException::class);
        $calendarService->createEntry($brand, [
            'title' => 'Invalid YouTube Poll',
            'platform' => SocialPlatform::YouTube->value,
            'content_format' => ContentFormat::Poll->value,
            'planned_publish_date' => '2027-01-21',
        ], $user);
    }

    public function test_ai_content_planning_agent_generates_validated_proposals_and_rejects_invalid_ids(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'AI Plan Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Aurora', 'timezone' => 'UTC'], $user);
        $pillar = app(ContentStrategyService::class)->upsertPillar($brand, ['name' => 'Insights', 'target_percentage' => 100], null, $user);
        $batches = app(BatchScheduleService::class)->generateBatchesForMonth($brand, 2027, 1);

        config()->set('ai.providers.gemini.api_key', 'test-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'entries' => [
                                    [
                                        'title' => 'AI Trend Breakdown',
                                        'content_idea' => 'Break down 2027 shifts',
                                        'creative_brief' => '3-slide carousel',
                                        'platform' => 'instagram',
                                        'content_format' => 'poll', // Unsupported on Instagram -> should normalize
                                        'content_pillar_id' => 999999, // Invalid ID -> should fallback to brand's valid pillar
                                        'primary_objective' => 'brand_awareness',
                                        'suggested_publish_date' => '2027-01-18',
                                        'suggested_publish_time' => '11:00',
                                        'strategic_reason' => 'Matches Insights pillar',
                                    ],
                                    [
                                        'title' => 'Unsupported Platform Post',
                                        'platform' => 'tiktok_unknown', // Should be rejected
                                        'suggested_publish_date' => '2027-01-19',
                                    ],
                                ],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 200, 'candidatesTokenCount' => 100],
            ], 200),
        ]);

        $agent = app(ContentPlanningAgent::class);
        $result = $agent->generateProposal($brand, $user, 'Plan January Batch 1', $batches[0]);

        $this->assertCount(1, $result['proposals']);
        $this->assertEquals($pillar->id, $result['proposals'][0]['content_pillar_id']);
        $this->assertNotEquals('poll', $result['proposals'][0]['content_format']);

        $accepted = $agent->acceptProposals($brand, $result['proposals'], $user, $result['generation']);
        $this->assertCount(1, $accepted);
        $this->assertDatabaseHas('content_calendar_entries', ['title' => 'AI Trend Breakdown', 'brand_id' => $brand->id]);
    }

    public function test_content_pages_load_and_enforce_cross_organization_isolation_and_drive_sync(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $orgService = app(OrganizationService::class);
        $brandService = app(BrandService::class);

        $orgA = $orgService->createOrganization($userA, ['name' => 'Org A']);
        $orgB = $orgService->createOrganization($userB, ['name' => 'Org B']);

        $brandA = $brandService->createBrand($orgA, ['name' => 'Brand A'], $userA);
        $brandB = $brandService->createBrand($orgB, ['name' => 'Brand B'], $userB);

        $batchesA = app(BatchScheduleService::class)->generateBatchesForMonth($brandA, 2027, 1);
        $batchesB = app(BatchScheduleService::class)->generateBatchesForMonth($brandB, 2027, 1);

        $this->actingAs($userA);
        $this->get(route('content.strategy'))->assertOk();
        $this->get(route('content.pillars'))->assertOk();
        $this->get(route('content.calendar'))->assertOk();
        $this->get(route('content.calendar.week'))->assertOk();
        $this->get(route('content.calendar.day'))->assertOk();
        $this->get(route('content.calendar.list'))->assertOk();
        $this->get(route('content.batches.index'))->assertOk();
        $this->get(route('content.batches.show', $batchesA[0]))->assertOk();
        $this->get(route('content.schedule-settings'))->assertOk();

        // Cross-org isolation
        $this->get(route('content.batches.show', $batchesB[0]))->assertForbidden();

        // Drive export
        $this->app->instance(GoogleDriveGatewayInterface::class, new class implements GoogleDriveGatewayInterface
        {
            public function getAuthorizationUrl(string $state): string { return ''; }
            public function exchangeAuthorizationCode(string $code): array { return []; }
            public function refreshAccessToken(string $refreshToken): array { return ['access_token' => 't', 'expires_in' => 3600, 'refresh_token' => null]; }
            public function listFolders(string $accessToken, ?string $parentFolderId = null): array { return []; }
            public function createFolder(string $accessToken, string $name, ?string $parentFolderId = null): array { return ['id' => 'drv-' . uniqid(), 'name' => $name, 'web_view_link' => null]; }
            public function uploadFile(string $accessToken, string $name, string $content, string $mimeType, string $parentFolderId): array { return ['id' => 'drv-batch-file', 'name' => $name, 'web_view_link' => null]; }
            public function revokeToken(string $token): void {}
        });

        $orgA->googleDriveConnection()->create([
            'connected_by_user_id' => $userA->id,
            'access_token' => 'tok',
            'refresh_token' => 'ref',
            'token_expires_at' => now()->addHour(),
            'root_folder_id' => 'drv-root',
            'root_folder_name' => 'Root',
            'status' => 'connected',
        ]);

        $this->post(route('content.batches.sync-drive', $batchesA[0]))->assertRedirect();
        $this->assertEquals('drv-batch-file', $batchesA[0]->fresh()->drive_folder_id);
    }
}
