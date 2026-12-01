<?php

namespace Tests\Feature;

use App\Enums\ContentFormat;
use App\Enums\SocialPlatform;
use App\Jobs\GenerateImageAssetJob;
use App\Livewire\Studio\ImageQueueMonitor;
use App\Models\AiProvider;
use App\Models\ContentStudioAsset;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Context\TenantContext;
use App\Services\Organization\OrganizationService;
use App\Services\Studio\ContentStudioService;
use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ImageQueueMonitorTest extends TestCase
{
    use RefreshDatabase;

    private function createProjectFor(User $user, string $orgName, string $brandName, string $projectTitle)
    {
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => $orgName]);
        $brand = app(BrandService::class)->createBrand($org, ['name' => $brandName, 'timezone' => 'UTC'], $user);

        app(TenantContext::class)->switchOrganization($user, $org);
        app(TenantContext::class)->switchBrand($user, $brand);

        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => $projectTitle,
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::SingleImage->value,
        ], $user);

        return [$org, $brand, $project];
    }

    private function makePayload(int $projectId, array $options, ?int $userId = null): string
    {
        $job = new GenerateImageAssetJob($projectId, $options, $userId);

        return json_encode([
            'uuid' => (string) Str::uuid(),
            'displayName' => GenerateImageAssetJob::class,
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'maxTries' => 2,
            'data' => [
                'commandName' => GenerateImageAssetJob::class,
                'command' => serialize($job),
            ],
        ], JSON_THROW_ON_ERROR);
    }

    public function test_image_queue_page_renders_and_isolates_tenant_jobs(): void
    {
        $user = User::factory()->create();
        [, , $project] = $this->createProjectFor($user, 'Org One', 'Brand One', 'Launch Hero');

        $otherUser = User::factory()->create();
        [, , $otherProject] = $this->createProjectFor($otherUser, 'Org Two', 'Brand Two', 'Secret Other Project');

        DB::table('jobs')->insert([
            [
                'queue' => 'default',
                'payload' => $this->makePayload($project->id, ['prompt' => 'Neon synth studio', 'aspect_ratio' => '1:1', 'count' => 1], $user->id),
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => now()->timestamp,
                'created_at' => now()->timestamp,
            ],
            [
                'queue' => 'default',
                'payload' => $this->makePayload($otherProject->id, ['prompt' => 'Hidden prompt', 'aspect_ratio' => '1:1', 'count' => 1], $otherUser->id),
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => now()->timestamp,
                'created_at' => now()->timestamp,
            ],
        ]);

        $this->actingAs($user)
            ->get(route('studio.image-queue'))
            ->assertOk()
            ->assertSee('AI Image Generation Queue')
            ->assertSee('Launch Hero')
            ->assertSee('Neon synth studio')
            ->assertDontSee('Secret Other Project')
            ->assertDontSee('Hidden prompt');
    }

    public function test_failed_job_can_be_retried_and_requeued(): void
    {
        $user = User::factory()->create();
        [, , $project] = $this->createProjectFor($user, 'Org Retry', 'Brand Retry', 'Retry Project');

        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => $this->makePayload($project->id, ['prompt' => 'Minimalist album cover', 'aspect_ratio' => '1:1', 'count' => 1], $user->id),
            'exception' => "RuntimeException: Gemini API request failed (503)\n#0 ...",
            'failed_at' => now(),
        ]);

        config(['queue.default' => 'database']);

        $this->actingAs($user);

        Livewire::test(ImageQueueMonitor::class)
            ->assertSee('Minimalist album cover')
            ->assertSee('Gemini API request failed (503)')
            ->call('retryFailedJob', $uuid)
            ->assertDispatched('toast');

        $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);
        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_queued_job_can_be_run_immediately_from_ui(): void
    {
        Storage::fake('local');

        AiProvider::create([
            'name' => 'Gemini',
            'driver' => 'gemini',
            'api_key' => 'test-gemini-key',
            'default_model' => 'gemini-2.5-flash',
            'is_active' => true,
        ]);

        $this->app->instance(ImageGenerationProviderInterface::class, new class implements ImageGenerationProviderInterface {
            public function providerKey(): string
            {
                return 'gemini';
            }

            public function capabilities(string $model): array
            {
                return [
                    'aspect_ratios' => ['1:1', '16:9'],
                    'max_images' => 4,
                    'supports_negative_prompt' => true,
                ];
            }

            public function generate(array $params): array
            {
                return [[
                    'bytes' => 'fake-png-bytes',
                    'mime_type' => 'image/png',
                    'dimensions' => '1024x1024',
                ]];
            }
        });

        $user = User::factory()->create();
        [, , $project] = $this->createProjectFor($user, 'Org Run', 'Brand Run', 'Instant Render');

        $jobId = DB::table('jobs')->insertGetId([
            'queue' => 'default',
            'payload' => $this->makePayload($project->id, ['prompt' => 'Studio headphones', 'aspect_ratio' => '1:1', 'count' => 1], $user->id),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        $this->actingAs($user);

        Livewire::test(ImageQueueMonitor::class)
            ->call('runQueuedJobNow', $jobId)
            ->assertDispatched('toast');

        $this->assertDatabaseMissing('jobs', ['id' => $jobId]);
        $this->assertDatabaseHas('content_studio_assets', [
            'content_studio_project_id' => $project->id,
            'status' => 'ready',
            'prompt' => 'Studio headphones',
        ]);
    }

    public function test_failed_asset_can_be_requeued(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        [$org, $brand, $project] = $this->createProjectFor($user, 'Org Asset', 'Brand Asset', 'Asset Retry');

        $asset = ContentStudioAsset::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_studio_project_id' => $project->id,
            'asset_type' => 'generated_image',
            'title' => 'Failed Visual',
            'prompt' => 'Vibrant concert poster',
            'aspect_ratio' => '16:9',
            'status' => 'failed',
            'error_message' => '503 high demand',
            'created_by_user_id' => $user->id,
        ]);

        $this->actingAs($user);

        Livewire::test(ImageQueueMonitor::class)
            ->assertSee('Failed Visual')
            ->call('retryAsset', $asset->id)
            ->assertDispatched('toast');

        Queue::assertPushed(GenerateImageAssetJob::class, function (GenerateImageAssetJob $job) use ($project) {
            return $job->projectId === $project->id
                && ($job->options['prompt'] ?? null) === 'Vibrant concert poster'
                && ($job->options['aspect_ratio'] ?? null) === '16:9';
        });
    }
}
