<?php

namespace App\Services\AI\Gemini;

use App\Services\AI\AIResponseParser;
use App\Services\AI\Contracts\AIProviderInterface;
use App\Services\AI\DTOs\AIRequest;
use App\Services\AI\DTOs\AIResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiProvider implements AIProviderInterface
{
    public function __construct(
        protected AIResponseParser $parser
    ) {}

    public function driver(): string
    {
        return 'gemini';
    }

    public function generate(AIRequest $request): AIResponse
    {
        $apiKey = $request->apiKey ?: config('ai.providers.gemini.api_key');
        if (! $apiKey) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $baseUrl = rtrim($request->baseUrl ?: (string) config('ai.providers.gemini.base_url'), '/');
        $payload = $this->buildPayload($request);
        $models = $this->candidateModels($request->model);

        $waitSeconds = app()->runningUnitTests() ? 0 : (int) config('ai.providers.gemini.retry_wait_seconds', 30);
        // Queue workers / CLI can wait multiple 30s cycles; web requests cap at 1 wait cycle (30s) to avoid HTTP gateway 524 timeouts.
        $maxCycles = app()->runningUnitTests()
            ? 2
            : (app()->runningInConsole() ? max(1, (int) config('ai.providers.gemini.max_wait_cycles', 6)) : 2);

        $lastError = 'Gemini API request failed.';

        for ($cycle = 1; $cycle <= $maxCycles; $cycle++) {
            $sawTransient = false;

            foreach ($models as $model) {
                $endpoint = "{$baseUrl}/models/{$model}:generateContent";

                try {
                    $response = Http::timeout($request->timeoutSeconds)
                        ->withHeaders(['x-goog-api-key' => $apiKey])
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->acceptJson()
                        ->post($endpoint, $payload);
                } catch (\Throwable $e) {
                    $sawTransient = true;
                    $lastError = $e->getMessage();
                    continue;
                }

                if ($response->successful()) {
                    return $this->parser->parseGeminiResponse(
                        $response->json() ?? [],
                        $request->responseSchema !== null
                    );
                }

                $status = $response->status();
                $errorMessage = $response->json('error.message') ?? $response->body();
                $lastError = "Gemini API request failed ({$status}): {$errorMessage}";

                if (in_array($status, [404, 429, 500, 502, 503, 504], true)) {
                    if ($status !== 404) {
                        $sawTransient = true;
                    }
                    continue;
                }

                // Non-retryable error (e.g. 400 invalid key / unsupported region)
                throw new RuntimeException($lastError);
            }

            if (! $sawTransient || $cycle >= $maxCycles) {
                break;
            }

            if ($waitSeconds > 0) {
                sleep($waitSeconds);
            }
        }

        throw new RuntimeException($lastError);
    }

    /**
     * @return list<string>
     */
    protected function candidateModels(string $primaryModel): array
    {
        $fallbacks = (array) config('ai.providers.gemini.fallback_models', [
            'gemini-3.8-flash',
            'gemini-3-flash-preview',
            'gemini-flash-latest',
            'gemini-3.1-pro-preview',
            'gemini-3.8-pro',
        ]);

        return array_values(array_unique(array_filter(array_merge([$primaryModel], $fallbacks))));
    }

    public function stream(AIRequest $request, callable $onChunk): AIResponse
    {
        $apiKey = $request->apiKey ?: config('ai.providers.gemini.api_key');
        if (! $apiKey) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $baseUrl = rtrim($request->baseUrl ?: (string) config('ai.providers.gemini.base_url'), '/');
        $endpoint = "{$baseUrl}/models/{$request->model}:streamGenerateContent?alt=sse";
        $payload = $this->buildPayload($request);

        $response = Http::timeout($request->timeoutSeconds)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->withOptions(['stream' => true, 'force_ip_resolve' => 'v4'])
            ->post($endpoint, $payload);

        if ($response->failed()) {
            $errorMessage = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Gemini streaming request failed ({$response->status()}): {$errorMessage}");
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $fullText = '';
        $toolCalls = [];
        $inputTokens = 0;
        $outputTokens = 0;
        $finishReason = 'STOP';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);

                if (! str_starts_with($line, 'data:')) {
                    continue;
                }

                $json = trim(substr($line, 5));
                if ($json === '' || $json === '[DONE]') {
                    continue;
                }

                $chunk = json_decode($json, true);
                if (! is_array($chunk)) {
                    continue;
                }

                $parsed = $this->parser->parseGeminiResponse($chunk, false);
                if ($parsed->content !== '') {
                    $fullText .= $parsed->content;
                    $onChunk($parsed->content);
                }
                if ($parsed->hasToolCalls()) {
                    $toolCalls = array_merge($toolCalls, $parsed->toolCalls);
                }
                $inputTokens = max($inputTokens, $parsed->inputTokens);
                $outputTokens = max($outputTokens, $parsed->outputTokens);
                $finishReason = $parsed->finishReason;
            }
        }

        return new AIResponse(
            content: trim($fullText),
            toolCalls: $toolCalls,
            structuredData: null,
            inputTokens: $inputTokens,
            outputTokens: $outputTokens,
            finishReason: $finishReason,
            raw: [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPayload(AIRequest $request): array
    {
        $contents = [];

        foreach ($request->messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'model' : ($msg['role'] === 'tool' ? 'user' : 'user');
            $parts = [];

            if (! empty($msg['content'])) {
                $parts[] = ['text' => (string) $msg['content']];
            }

            if (! empty($msg['tool_calls'])) {
                foreach ($msg['tool_calls'] as $call) {
                    $parts[] = [
                        'functionCall' => [
                            'name' => $call['name'],
                            'args' => empty($call['args']) ? (object) [] : $call['args'],
                        ],
                    ];
                }
            }

            if (! empty($msg['tool_results'])) {
                foreach ($msg['tool_results'] as $result) {
                    $parts[] = [
                        'functionResponse' => [
                            'name' => $result['name'],
                            'response' => ['result' => $result['result']],
                        ],
                    ];
                }
            }

            if (! empty($parts)) {
                $contents[] = [
                    'role' => $role,
                    'parts' => $parts,
                ];
            }
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $request->temperature,
                'maxOutputTokens' => $request->maxOutputTokens,
            ],
        ];

        if ($request->systemInstruction) {
            $payload['systemInstruction'] = [
                'parts' => [['text' => $request->systemInstruction]],
            ];
        }

        if (! empty($request->tools)) {
            $payload['tools'] = [
                ['functionDeclarations' => $request->tools],
            ];
        }

        if ($request->responseSchema !== null) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
            $payload['generationConfig']['responseSchema'] = $request->responseSchema;
        }

        return $payload;
    }
}
