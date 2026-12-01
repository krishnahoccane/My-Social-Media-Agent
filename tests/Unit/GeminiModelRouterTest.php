<?php

namespace Tests\Unit;

use App\Services\AI\AIResponseParser;
use App\Services\AI\DTOs\AIRequest;
use App\Services\AI\Gemini\GeminiModelRouter;
use App\Services\AI\Gemini\GeminiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiModelRouterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_plain_text_request_includes_lite_and_open_gemma_models(): void
    {
        $router = new GeminiModelRouter();
        $request = new AIRequest(
            model: 'gemini-3.5-flash-lite',
            messages: [['role' => 'user', 'content' => 'Write a short Instagram caption.']],
        );

        $candidates = $router->candidatesForRequest($request);

        $this->assertContains('gemini-3.5-flash-lite', $candidates);
        $this->assertContains('gemini-3.1-flash-lite-preview', $candidates);
        $this->assertContains('gemma-4-31b-it', $candidates);
        $this->assertContains('gemma-4-26b-it', $candidates);
        $this->assertContains('gemini-4-hydrogen', $candidates);
    }

    public function test_structured_or_tool_request_excludes_gemma_models(): void
    {
        $router = new GeminiModelRouter();
        $request = new AIRequest(
            model: 'gemini-3.8-flash',
            messages: [['role' => 'user', 'content' => 'Return JSON']],
            tools: [['name' => 'list_brands', 'description' => 'List brands']],
            responseSchema: ['type' => 'object'],
        );

        $candidates = $router->candidatesForRequest($request);

        $this->assertNotContains('gemma-4-31b-it', $candidates);
        $this->assertNotContains('gemma-4-26b-it', $candidates);
        $this->assertContains('gemini-3.5-flash-lite', $candidates);
        $this->assertContains('gemini-2.5-flash', $candidates);
    }

    public function test_grounded_search_uses_gemini_25_models_with_search_quota(): void
    {
        $router = new GeminiModelRouter();
        $candidates = $router->candidatesForGroundedSearch();

        $this->assertSame(['gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-flash-latest'], $candidates);
    }

    public function test_cooldown_deprioritizes_rate_limited_model(): void
    {
        $router = new GeminiModelRouter();
        $request = new AIRequest(
            model: 'gemini-3.5-flash-lite',
            messages: [['role' => 'user', 'content' => 'Hello']],
        );

        $router->markFailure('gemini-3.5-flash-lite', 429, 'You exceeded your current quota.');
        $candidates = $router->candidatesForRequest($request);

        $this->assertNotSame('gemini-3.5-flash-lite', $candidates[0]);
        $this->assertSame('gemini-3.5-flash-lite', end($candidates));
    }

    public function test_gemma_fallback_merges_system_instruction_into_user_prompt(): void
    {
        Http::fake([
            '*models/gemma-4-31b-it:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Gemma reply']]],
                    'finishReason' => 'STOP',
                ]],
            ], 200),
            '*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        $provider = new GeminiProvider(new AIResponseParser(), new GeminiModelRouter());
        $response = $provider->generate(new AIRequest(
            model: 'gemma-4-31b-it',
            systemInstruction: 'Be concise.',
            messages: [['role' => 'user', 'content' => 'Say hi']],
            apiKey: 'test-key',
        ));

        $this->assertSame('Gemma reply', $response->content);

        Http::assertSent(function ($req) {
            if (! str_contains($req->url(), 'gemma-4-31b-it:generateContent')) {
                return false;
            }
            $data = $req->data();

            return ! isset($data['systemInstruction'])
                && str_contains($data['contents'][0]['parts'][0]['text'] ?? '', 'Be concise.');
        });
    }
}
