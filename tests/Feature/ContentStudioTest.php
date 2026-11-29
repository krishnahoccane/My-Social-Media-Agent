<?php

namespace Tests\Feature;

use App\Enums\ContentFormat;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use App\Enums\StudioProjectStatus;
use App\Jobs\ArchiveStudioAssetToDriveJob;
use App\Models\AiProvider;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\GoogleDriveConnection;
use App\Models\ImageProviderSetting;
use App\Models\User;
use App\Services\AI\Tools\AIToolExecutor;
use App\Services\Brand\BrandService;
use App\Services\Content\ContentCalendarService;
use App\Services\Context\TenantContext;
use App\Services\GoogleDrive\GoogleDriveGatewayInterface;
use App\Services\Organization\OrganizationService;
use App\Services\Studio\CarouselStudioService;
use App\Services\Studio\ContentCopywritingService;
use App\Services\Studio\ContentStudioService;
use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
use App\Services\Studio\CreativeBriefService;
use App\Services\Studio\ImageGenerationManager;
use App\Services\Studio\StoryboardStudioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ContentStudioTest extends TestCase
{
    use RefreshDatabase;

    private function seedActiveGeminiProvider(): void
    {
        AiProvider::create([
            'name' => 'Gemini',
            'driver' => 'gemini',
            'api_key' => 'test-gemini-key',
            'default_model' => 'gemini-2.5-flash',
            'is_active' => true,
        ]);
    }

    public function test_studio_routes_and_calendar_entry_integration_preserve_entry_and_no_auto_approval(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Studio Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Nova Studio', 'timezone' => 'UTC'], $user);

        app(TenantContext::class)->switchOrganization($user, $org);
        app(TenantContext::class)->switchBrand($user, $brand);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Q4 Product Spotlight',
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::Carousel->value,
            'content_idea' => 'Highlight top 3 customer wins',
            'planned_publish_date' => '2027-02-10',
            'planned_publish_time' => '11:00',
        ], $user);

        $this->actingAs($user)
            ->get(route('studio.index'))
            ->assertOk()
            ->assertSee('AI Content Studio');

        $this->actingAs($user)
            ->get(route('studio.assets'))
            ->assertOk()
            ->assertSee('Asset Library');

        $this->actingAs($user)
            ->get(route('studio.image-settings'))
            ->assertOk()
            ->assertSee('Image Generation Provider');

        $response = $this->actingAs($user)->get(route('studio.from-calendar', $entry));
        $project = ContentStudioProject::forBrand($brand)->firstOrFail();

        $response->assertRedirect(route('studio.show', $project));
        $this->actingAs($user)->get(route('studio.show', $project))->assertOk()->assertSee('Q4 Product Spotlight');

        $entry->refresh();
        $this->assertEquals('Q4 Product Spotlight', $entry->title);
        $this->assertEquals(ContentPlanningStatus::Planned, $entry->planning_status);
        $this->assertEquals($entry->id, $project->content_calendar_entry_id);

        // Attach to another calendar entry
        $entry2 = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Backup Slot',
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::Carousel->value,
            'planned_publish_date' => '2027-02-12',
            'planned_publish_time' => '11:00',
        ], $user);

        app(ContentStudioService::class)->attachToCalendarEntry($project, $entry2, $user);

        $project->refresh();
        $entry2->refresh();
        $this->assertEquals($entry2->id, $project->content_calendar_entry_id);
        $this->assertEquals(ContentPlanningStatus::Planned, $entry2->planning_status);
        $this->assertEquals(2, $entry2->revision_number);
    }

    public function test_copywriting_variations_transformations_and_brief_revisions(): void
    {
        $this->seedActiveGeminiProvider();
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Copy Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Lumen', 'timezone' => 'UTC'], $user);

        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => 'AI Workflow Launch',
            'topic' => 'Save 5 hours weekly on social planning',
            'platform' => 'instagram',
            'content_format' => 'single_image',
        ], $user);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'variations' => [
                                [
                                    'hook' => 'Stop spending Sundays writing captions.',
                                    'primary_text' => 'Plan a full month of on-brand posts in minutes.',
                                    'cta' => 'Try it today',
                                    'hashtags' => ['#MarketingAI', '#SocialOps'],
                                ],
                                [
                                    'hook' => 'Your brand voice, scaled.',
                                    'primary_text' => 'Keep every channel consistent without burnout.',
                                    'cta' => 'Book a demo',
                                    'hashtags' => ['#BrandStrategy'],
                                ],
                            ],
                        ])]]],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 90, 'totalTokenCount' => 210],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'hook' => 'Cut caption writing by 5 hrs/wk.',
                            'primary_text' => 'On-brand posts in minutes.',
                            'cta' => 'Start now',
                            'hashtags' => ['#MarketingAI'],
                        ])]]],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 80, 'candidatesTokenCount' => 50, 'totalTokenCount' => 130],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => json_encode([
                            'key_message' => 'Reclaim 5 hours a week with AI Content Studio.',
                            'creative_direction' => 'Clean dark workspace showing fast workflow.',
                            'visual_mood' => 'High-contrast modern studio',
                            'text_overlay' => '5 Hours Saved Weekly',
                            'cta' => 'Start Free Trial',
                            'ai_generation_instructions' => 'Minimalist dark desk with glowing lime accents',
                        ])]]],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 70, 'totalTokenCount' => 170],
                ], 200),
        ]);

        $copyService = app(ContentCopywritingService::class);
        $variations = $copyService->generateVariations($project, 'medium_caption', 2, 'en', null, $user);

        $this->assertCount(2, $variations);
        $this->assertEquals(StudioProjectStatus::ReadyForReview, $project->fresh()->status);

        $transformed = $copyService->transformVariation($variations[0], 'shorten', $user);
        $this->assertEquals('Cut caption writing by 5 hrs/wk.', $transformed->hook);
        $this->assertTrue($transformed->version_number > $variations[0]->version_number);

        $briefService = app(CreativeBriefService::class);
        $brief = $briefService->generateBrief($project, $user);
        $this->assertEquals(1, $brief->revision_number);
        $this->assertEquals('Start Free Trial', $brief->cta);

        $brief = $briefService->upsertBrief($project, [
            'key_message' => 'Updated key message',
            'cta' => 'Join Waitlist',
        ], $user);
        $this->assertEquals(2, $brief->revision_number);
        $this->assertCount(2, $brief->revisions);
    }

    public function test_image_generation_capability_check_temp_storage_and_drive_archive_cleanup(): void
    {
        Storage::fake('local');
        Queue::fake();

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Visual Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Verve', 'timezone' => 'UTC'], $user);

        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => 'Hero Graphic',
            'platform' => 'instagram',
            'content_format' => 'single_image',
        ], $user);

        ImageProviderSetting::create([
            'provider_key' => 'gemini_imagen',
            'name' => 'Gemini Imagen',
            'api_key' => 'img-key-123',
            'default_model' => 'imagen-3.0-generate-002',
            'is_active' => true,
            'max_images_per_request' => 4,
            'max_file_size_mb' => 10,
        ]);

        $this->app->bind(ImageGenerationProviderInterface::class, function () {
            return new class implements ImageGenerationProviderInterface {
                public function providerKey(): string { return 'gemini_imagen'; }
                public function capabilities(?string $model = null): array
                {
                    return [
                        'supports_negative_prompt' => true,
                        'supports_reference_image' => false,
                        'aspect_ratios' => ['1:1', '4:5', '16:9', '9:16'],
                        'max_images' => 4,
                    ];
                }
                public function generate(array $options): array
                {
                    return [[
                        'bytes' => 'fake-png-binary-content',
                        'mime_type' => 'image/png',
                        'dimensions' => '1024x1024',
                    ]];
                }
            };
        });

        $assets = app(ImageGenerationManager::class)->generateForProject($project, [
            'prompt' => 'Minimalist product shot on dark slate',
            'aspect_ratio' => '1:1',
            'count' => 1,
        ], $user);

        $this->assertCount(1, $assets);
        $asset = $assets[0];
        $this->assertNotNull($asset->temp_local_path);
        Storage::disk('local')->assertExists($asset->temp_local_path);
        Queue::assertPushed(ArchiveStudioAssetToDriveJob::class);

        // Now execute ArchiveStudioAssetToDriveJob with mocked GoogleDriveGatewayInterface
        GoogleDriveConnection::create([
            'organization_id' => $org->id,
            'connected_by_user_id' => $user->id,
            'google_email' => 'owner@example.com',
            'access_token' => 'token',
            'root_folder_id' => 'root-1',
            'status' => 'connected',
        ]);

        $this->app->bind(GoogleDriveGatewayInterface::class, function () {
            return new class implements GoogleDriveGatewayInterface {
                public function getAuthorizationUrl(string $state): string { return 'https://example.com'; }
                public function exchangeAuthorizationCode(string $code): array { return []; }
                public function refreshAccessToken(string $refreshToken): array { return []; }
                public function listFolders(string $accessToken, ?string $parentFolderId = null): array { return []; }
                public function createFolder(string $accessToken, string $name, ?string $parentFolderId = null): array
                {
                    return ['id' => 'folder-' . md5($name), 'name' => $name, 'web_view_link' => null];
                }
                public function uploadFile(string $accessToken, string $name, string $content, string $mimeType, string $parentFolderId): array
                {
                    return [
                        'id' => 'drive-file-999',
                        'name' => $name,
                        'web_view_link' => 'https://drive.google.com/file/d/drive-file-999/view',
                    ];
                }
                public function revokeToken(string $token): void {}
            };
        });

        (new ArchiveStudioAssetToDriveJob($asset->id))->handle(app(\App\Services\GoogleDrive\GoogleDriveService::class));

        $asset->refresh();
        $this->assertEquals('drive-file-999', $asset->drive_file_id);
        $this->assertNull($asset->temp_local_path);
        $this->assertEquals('synced', $asset->drive_sync_status);
    }

    public function test_disabled_image_provider_blocks_generation_cleanly(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'NoImg Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Plain', 'timezone' => 'UTC'], $user);

        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => 'Blocked Visual',
            'platform' => 'instagram',
            'content_format' => 'single_image',
        ], $user);

        ImageProviderSetting::create([
            'provider_key' => 'gemini_imagen',
            'name' => 'Gemini Imagen',
            'api_key' => 'img-key',
            'default_model' => 'imagen-3.0-generate-002',
            'is_active' => false,
        ]);

        $this->expectException(RuntimeException::class);
        app(ImageGenerationManager::class)->generateForProject($project, ['prompt' => 'Test'], $user);
    }

    public function test_carousel_and_storyboard_crud_and_reordering(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Format Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Orbit', 'timezone' => 'UTC'], $user);

        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => 'Multi-Format Campaign',
            'platform' => 'instagram',
            'content_format' => 'carousel',
        ], $user);

        $carouselService = app(CarouselStudioService::class);
        $carousel = $carouselService->getOrCreateCarousel($project);
        $s1 = $carouselService->addSlide($carousel, ['headline' => 'Hook Slide', 'slide_role' => 'hook']);
        $s2 = $carouselService->addSlide($carousel, ['headline' => 'Value Slide', 'slide_role' => 'value']);
        $carouselService->reorderSlides($carousel, [$s2->id, $s1->id]);

        $this->assertEquals(1, $s2->fresh()->slide_number);
        $this->assertEquals(2, $s1->fresh()->slide_number);

        $carouselService->deleteSlide($s1);
        $this->assertCount(1, $carousel->fresh()->slides);

        $sbService = app(StoryboardStudioService::class);
        $sb = $sbService->getOrCreateStoryboard($project);
        $sc1 = $sbService->addScene($sb, ['duration_seconds' => 3, 'visual_description' => 'Opening hook']);
        $sc2 = $sbService->addScene($sb, ['duration_seconds' => 7, 'visual_description' => 'Product demo']);
        $sbService->reorderScenes($sb, [$sc2->id, $sc1->id]);

        $this->assertEquals(1, $sc2->fresh()->scene_number);
        $this->assertEquals(10, $sb->scenes()->sum('duration_seconds'));
    }

    public function test_ai_studio_tools_and_cross_tenant_isolation(): void
    {
        $this->seedActiveGeminiProvider();
        $userA = User::factory()->create();
        $orgA = app(OrganizationService::class)->createOrganization($userA, ['name' => 'Org A']);
        $brandA = app(BrandService::class)->createBrand($orgA, ['name' => 'Brand A', 'timezone' => 'UTC'], $userA);

        $userB = User::factory()->create();
        $orgB = app(OrganizationService::class)->createOrganization($userB, ['name' => 'Org B']);
        $brandB = app(BrandService::class)->createBrand($orgB, ['name' => 'Brand B', 'timezone' => 'UTC'], $userB);

        $projectA = app(ContentStudioService::class)->createProject($brandA, [
            'title' => 'Org A Secret Launch',
            'platform' => 'linkedin',
            'content_format' => 'text_post',
        ], $userA);

        ContentStudioAsset::create([
            'organization_id' => $orgA->id,
            'brand_id' => $brandA->id,
            'content_studio_project_id' => $projectA->id,
            'asset_type' => 'image',
            'title' => 'Brand A Asset',
            'status' => 'archived',
        ]);

        // Cross-org access forbidden
        $this->actingAs($userB)
            ->get(route('studio.show', $projectA))
            ->assertForbidden();

        // Cross-org super admin image settings forbidden for non-super-admin
        $this->actingAs($userB)
            ->get(route('studio.image-settings'))
            ->assertForbidden();

        // AI Studio tools respect brand isolation
        $executor = app(AIToolExecutor::class);
        $assetsResult = $executor->execute('get_brand_assets', [], $orgA, $brandA, $userA);
        $this->assertCount(1, $assetsResult['assets']);

        $otherBrandAssets = $executor->execute('get_brand_assets', [], $orgB, $brandB, $userB);
        $this->assertCount(0, $otherBrandAssets['assets']);

        $projectToolResult = $executor->execute('get_content_project', ['project_id' => $projectA->id], $orgB, $brandB, $userB);
        $this->assertArrayHasKey('error', $projectToolResult);
    }
}
