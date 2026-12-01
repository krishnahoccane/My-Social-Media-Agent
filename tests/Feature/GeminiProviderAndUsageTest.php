<?php

namespace Tests\Feature;

use App\Models\AiModelSetting;
use App\Models\AiProvider;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GeminiProviderAndUsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_gemini_provider_handles_mocked_response_and_tracks_usage_with_configurable_pricing(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'AI Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Nova'], $user);

        $provider = AiProvider::create([
            'organization_id' => $org->id,
            'name' => 'Gemini Org Provider',
            'driver' => 'gemini',
            'api_key' => 'test-gemini-key',
            'default_model' => 'gemini-2.5-flash',
            'timeout_seconds' => 30,
            'is_active' => true,
        ]);

        AiModelSetting::create([
            'ai_provider_id' => $provider->id,
            'model_name' => 'gemini-2.5-flash',
            'display_name' => 'Gemini 2.5 Flash',
            'input_cost_per_1m' => 0.15,
            'output_cost_per_1m' => 0.60,
            'is_default' => true,
            'is_active' => true,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Here is your campaign outline.']],
                    ],
                    'finishReason' => 'STOP',
                ]],
                'usageMetadata' => [
                    'promptTokenCount' => 1000,
                    'candidatesTokenCount' => 500,
                ],
            ], 200),
        ]);

        $response = app(AIRequestHandler::class)->send(
            organization: $org,
            brand: $brand,
            user: $user,
            conversation: null,
            systemInstruction: 'You are a marketing manager.',
            messages: [['role' => 'user', 'content' => 'Plan a campaign']],
        );

        $this->assertEquals('Here is your campaign outline.', $response->content);
        $this->assertEquals(1000, $response->inputTokens);
        $this->assertEquals(500, $response->outputTokens);

        $log = AiUsageLog::where('organization_id', $org->id)->firstOrFail();
        $this->assertEquals('gemini', $log->provider);
        $this->assertEquals('gemini-2.5-flash', $log->model);
        $this->assertEquals('success', $log->status);
        $this->assertEqualsWithDelta(0.00045, (float) $log->estimated_cost, 0.000001);
    }

    public function test_gemini_provider_records_failed_usage_log_on_api_error(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Error Org']);
        config()->set('ai.providers.gemini.api_key', 'test-key');
        config()->set('ai.providers.gemini.max_retries', 0);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Quota exceeded'],
            ], 429),
        ]);

        try {
            app(AIRequestHandler::class)->send(
                organization: $org,
                brand: null,
                user: $user,
                conversation: null,
                systemInstruction: null,
                messages: [['role' => 'user', 'content' => 'Hello']],
            );
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Quota exceeded', $e->getMessage());
        }

        $this->assertDatabaseHas('ai_usage_logs', [
            'organization_id' => $org->id,
            'status' => 'failed',
        ]);
    }

    public function test_gemini_provider_auto_switches_models_on_503_high_demand(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Fallback Org']);

        AiProvider::create([
            'organization_id' => $org->id,
            'name' => 'Gemini Fallback Provider',
            'driver' => 'gemini',
            'api_key' => 'test-gemini-key',
            'default_model' => 'gemini-3.8-flash',
            'timeout_seconds' => 30,
            'is_active' => true,
        ]);

        Http::fake([
            '*/models/gemini-3.8-flash:generateContent' => Http::response([
                'error' => ['message' => 'This model is currently experiencing high demand.'],
            ], 503),
            '*/models/gemini-3-flash-preview:generateContent' => Http::response([
                'error' => ['message' => 'Model overloaded.'],
            ], 503),
            '*/models/gemini-flash-latest:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Recovered via fallback model.']]],
                    'finishReason' => 'STOP',
                ]],
                'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5],
            ], 200),
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Unexpected fallback'],
            ], 503),
        ]);

        $response = app(AIRequestHandler::class)->send(
            organization: $org,
            brand: null,
            user: $user,
            conversation: null,
            systemInstruction: null,
            messages: [['role' => 'user', 'content' => 'Hello']],
        );

        $this->assertSame('Recovered via fallback model.', $response->content);
    }
}
