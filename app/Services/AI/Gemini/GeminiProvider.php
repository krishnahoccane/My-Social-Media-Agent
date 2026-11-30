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
        $endpoint = "{$baseUrl}/models/{$request->model}:generateContent";
        $payload = $this->buildPayload($request);
        $maxRetries = (int) config('ai.providers.gemini.max_retries', 2);

        $curlOptions = defined('CURLOPT_IPRESOLVE') ? [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4] : [];

        $response = Http::timeout($request->timeoutSeconds)
            ->retry($maxRetries, fn (int $attempt) => $attempt * 1500, function ($exception) {
                return $exception instanceof RequestException
                    && in_array($exception->response?->status(), [429, 500, 502, 503, 504], true);
            }, throw: false)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->withOptions(['curl' => $curlOptions])
            ->acceptJson()
            ->post($endpoint, $payload);

        if ($response->failed()) {
            $errorMessage = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Gemini API request failed ({$response->status()}): {$errorMessage}");
        }

        return $this->parser->parseGeminiResponse(
            $response->json() ?? [],
            $request->responseSchema !== null
        );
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

        $curlOptions = defined('CURLOPT_IPRESOLVE') ? [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4] : [];

        $response = Http::timeout($request->timeoutSeconds)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->withOptions(['stream' => true, 'curl' => $curlOptions])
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
