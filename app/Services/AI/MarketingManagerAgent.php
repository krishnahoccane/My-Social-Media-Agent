<?php

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use App\Services\AI\Tools\AIToolExecutor;
use App\Services\AI\Tools\AIToolRegistry;
use Illuminate\Support\Str;
use Throwable;

class MarketingManagerAgent
{
    public function __construct(
        protected BrandContextService $contextService,
        protected AIRequestHandler $requestHandler,
        protected AIToolRegistry $toolRegistry,
        protected AIToolExecutor $toolExecutor
    ) {}

    public function reply(
        AiConversation $conversation,
        User $user,
        string $userPrompt,
        ?callable $streamCallback = null
    ): AiMessage {
        $organization = $conversation->organization;
        $brand = $conversation->brand;

        $userMessage = AiMessage::create([
            'ai_conversation_id' => $conversation->id,
            'organization_id' => $organization->id,
            'brand_id' => $brand?->id,
            'user_id' => $user->id,
            'role' => 'user',
            'content' => $userPrompt,
            'status' => 'completed',
        ]);

        if ($conversation->title === 'New Conversation') {
            $conversation->update([
                'title' => Str::limit(trim($userPrompt), 60),
            ]);
        }

        return $this->generateAssistantResponse($conversation, $organization, $brand, $user, $streamCallback);
    }

    public function regenerateLastResponse(
        AiConversation $conversation,
        User $user,
        ?callable $streamCallback = null
    ): AiMessage {
        $lastAssistant = $conversation->messages()
            ->where('role', 'assistant')
            ->latest('id')
            ->first();

        if ($lastAssistant) {
            $lastAssistant->delete();
        }

        return $this->generateAssistantResponse(
            $conversation,
            $conversation->organization,
            $conversation->brand,
            $user,
            $streamCallback
        );
    }

    protected function generateAssistantResponse(
        AiConversation $conversation,
        Organization $organization,
        ?Brand $brand,
        User $user,
        ?callable $streamCallback = null
    ): AiMessage {
        $context = $this->contextService->buildContext($organization, $brand, $conversation);
        $messages = $context['history'];
        $tools = $this->toolRegistry->declarations();

        $allToolCalls = [];
        $allToolResults = [];
        $totalInputTokens = 0;
        $totalOutputTokens = 0;

        try {
            $response = $this->requestHandler->send(
                organization: $organization,
                brand: $brand,
                user: $user,
                conversation: $conversation,
                systemInstruction: $context['system_instruction'],
                messages: $messages,
                tools: $tools,
                requestedModel: $conversation->model_name,
                streamCallback: $streamCallback,
            );

            $totalInputTokens += $response->inputTokens;
            $totalOutputTokens += $response->outputTokens;

            $rounds = 0;
            while ($response->hasToolCalls() && $rounds < 3) {
                $rounds++;
                $roundCalls = $response->toolCalls;
                $roundResults = [];

                foreach ($roundCalls as $call) {
                    $result = $this->toolExecutor->execute(
                        toolName: $call['name'],
                        arguments: $call['args'] ?? [],
                        organization: $organization,
                        brand: $brand,
                        user: $user,
                        conversation: $conversation
                    );

                    $roundResults[] = [
                        'name' => $call['name'],
                        'result' => $result,
                    ];
                }

                $allToolCalls = array_merge($allToolCalls, $roundCalls);
                $allToolResults = array_merge($allToolResults, $roundResults);

                $messages[] = [
                    'role' => 'assistant',
                    'content' => $response->content ?: null,
                    'tool_calls' => $roundCalls,
                ];
                $messages[] = [
                    'role' => 'tool',
                    'content' => null,
                    'tool_results' => $roundResults,
                ];

                $response = $this->requestHandler->send(
                    organization: $organization,
                    brand: $brand,
                    user: $user,
                    conversation: $conversation,
                    systemInstruction: $context['system_instruction'],
                    messages: $messages,
                    tools: $tools,
                    requestedModel: $conversation->model_name,
                    streamCallback: $streamCallback,
                );

                $totalInputTokens += $response->inputTokens;
                $totalOutputTokens += $response->outputTokens;
            }

            $assistantMessage = AiMessage::create([
                'ai_conversation_id' => $conversation->id,
                'organization_id' => $organization->id,
                'brand_id' => $brand?->id,
                'user_id' => $user->id,
                'role' => 'assistant',
                'content' => $response->content,
                'structured_payload' => $response->structuredData,
                'tool_calls' => $allToolCalls ?: null,
                'tool_results' => $allToolResults ?: null,
                'input_tokens' => $totalInputTokens,
                'output_tokens' => $totalOutputTokens,
                'status' => 'completed',
            ]);

            $conversation->update(['last_message_at' => now()]);

            return $assistantMessage;
        } catch (Throwable $e) {
            $failedMessage = AiMessage::create([
                'ai_conversation_id' => $conversation->id,
                'organization_id' => $organization->id,
                'brand_id' => $brand?->id,
                'user_id' => $user->id,
                'role' => 'assistant',
                'content' => null,
                'tool_calls' => $allToolCalls ?: null,
                'tool_results' => $allToolResults ?: null,
                'input_tokens' => $totalInputTokens,
                'output_tokens' => $totalOutputTokens,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            $conversation->update(['last_message_at' => now()]);

            return $failedMessage;
        }
    }
}
