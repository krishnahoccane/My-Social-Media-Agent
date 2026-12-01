<?php

namespace Tests\Unit;

use App\Enums\ContentFormat;
use App\Enums\SocialPlatform;
use App\Models\ImageProviderSetting;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use App\Services\Studio\ContentStudioService;
use App\Services\Studio\ImageGenerationManager;
use App\Services\Studio\Providers\CloudflareWorkersAiImageProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiProviderImageGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_cloudflare_provider_handles_json_and_binary_responses(): void
    {
        Http::fake([
            '*/ai/run/@cf/black-forest-labs/flux-1-schnell' => Http::response([
                'success' => true,
                'result' => ['image' => base64_encode('flux-png-bytes')],
            ], 200, ['Content-Type' => 'application/json']),
            '*/ai/run/@cf/bytedance/stable-diffusion-xl-lightning' => Http::response(
                'sdxl-binary-png',
                200,
                ['Content-Type' => 'image/png']
            ),
        ]);

        $provider = new CloudflareWorkersAiImageProvider();

        $flux = $provider->generate([
            'account_id' => 'acc-123',
            'api_token' => 'tok-123',
            'model' => '@cf/black-forest-labs/flux-1-schnell',
            'prompt' => 'A neon studio',
            'aspect_ratio' => '16:9',
            'count' => 1,
        ]);

        $this->assertSame('flux-png-bytes', $flux[0]['bytes']);
        $this->assertSame('1280x720', $flux[0]['dimensions']);

        $sdxl = $provider->generate([
            'account_id' => 'acc-123',
            'api_token' => 'tok-123',
            'model' => '@cf/bytedance/stable-diffusion-xl-lightning',
            'prompt' => 'A neon studio',
            'aspect_ratio' => '1:1',
            'count' => 1,
        ]);

        $this->assertSame('sdxl-binary-png', $sdxl[0]['bytes']);
        $this->assertSame('image/png', $sdxl[0]['mime_type']);
    }

    public function test_manager_skips_failing_model_and_succeeds_with_fallback(): void
    {
        Storage::fake('local');
        Queue::fake();

        Http::fake([
            '*/ai/run/@cf/black-forest-labs/flux-1-schnell' => Http::response([
                'success' => false,
                'errors' => [['message' => 'Daily neuron limit reached']],
            ], 429, ['Content-Type' => 'application/json']),
            '*/ai/run/@cf/bytedance/stable-diffusion-xl-lightning' => Http::response(
                'fallback-sdxl-bytes',
                200,
                ['Content-Type' => 'image/png']
            ),
        ]);

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'CF Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'CF Brand', 'timezone' => 'UTC'], $user);
        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => 'Fallback Visual',
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::SingleImage->value,
        ], $user);

        ImageProviderSetting::create([
            'provider_key' => 'cloudflare',
            'name' => 'Cloudflare + Gemini',
            'default_model' => '@cf/black-forest-labs/flux-1-schnell',
            'cloudflare_account_id' => 'acc-123',
            'cloudflare_api_token' => 'tok-123',
            'is_active' => true,
        ]);

        $assets = app(ImageGenerationManager::class)->generateForProject($project, [
            'prompt' => 'Abstract album cover',
            'aspect_ratio' => '1:1',
            'count' => 1,
        ], $user);

        $this->assertCount(1, $assets);
        $this->assertSame('cloudflare', $assets[0]->provider_used);
        $this->assertSame('@cf/bytedance/stable-diffusion-xl-lightning', $assets[0]->model_used);
    }
}
