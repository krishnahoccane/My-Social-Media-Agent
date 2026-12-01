<?php

namespace App\Services\AI;

use App\Services\AI\DTOs\AIResponse;

class AIResponseParser
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function parseGeminiResponse(array $payload, bool $expectJson = false): AIResponse
    {
        $candidate = $payload['candidates'][0] ?? [];
        $parts = $candidate['content']['parts'] ?? [];

        $textChunks = [];
        $toolCalls = [];

        foreach ($parts as $part) {
            if (! empty($part['thought'])) {
                continue;
            }
            if (isset($part['text'])) {
                $textChunks[] = (string) $part['text'];
            }
            if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                $toolCalls[] = [
                    'name' => (string) ($part['functionCall']['name'] ?? ''),
                    'args' => is_array($part['functionCall']['args'] ?? null) ? $part['functionCall']['args'] : [],
                ];
            }
        }

        $content = trim(implode('', $textChunks));
        $structuredData = null;

        if ($expectJson && $content !== '') {
            $decoded = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $content) ?? $content;
                $decoded = json_decode(trim($cleaned), true);

                if (json_last_error() !== JSON_ERROR_NONE && preg_match('/\{[\s\S]*\}/', $cleaned, $matches)) {
                    $decoded = json_decode($matches[0], true);
                }
            }

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $structuredData = $decoded;
            }
        }

        $usage = $payload['usageMetadata'] ?? [];

        return new AIResponse(
            content: $content,
            toolCalls: $toolCalls,
            structuredData: $structuredData,
            inputTokens: (int) ($usage['promptTokenCount'] ?? 0),
            outputTokens: (int) ($usage['candidatesTokenCount'] ?? 0),
            finishReason: (string) ($candidate['finishReason'] ?? 'STOP'),
            raw: $payload,
        );
    }
}
