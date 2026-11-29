<?php

namespace App\Services\AI;

use App\Models\AiAgentSetting;
use App\Models\AiConversation;
use App\Models\AiMemory;
use App\Models\Brand;
use App\Models\Organization;

class BrandContextService
{
    /**
     * @return array{
     *   system_instruction: string,
     *   history: list<array{role: string, content: ?string, tool_calls?: list<array<string, mixed>>, tool_results?: list<array<string, mixed>>}>
     * }
     */
    public function buildContext(
        Organization $organization,
        ?Brand $brand,
        ?AiConversation $conversation = null
    ): array {
        $maxChars = (int) config('ai.context.max_context_characters', 24000);
        $maxHistory = (int) config('ai.context.max_history_messages', 20);
        $maxMemories = (int) config('ai.context.max_memories', 15);

        $agentSetting = AiAgentSetting::query()
            ->where('organization_id', $organization->id)
            ->where('agent_key', 'marketing_manager')
            ->where(function ($q) use ($brand) {
                if ($brand) {
                    $q->where('brand_id', $brand->id)->orWhereNull('brand_id');
                } else {
                    $q->whereNull('brand_id');
                }
            })
            ->orderByRaw('brand_id IS NULL ASC')
            ->first();

        if ($agentSetting) {
            $maxHistory = $agentSetting->max_history_messages ?: $maxHistory;
            $maxMemories = $agentSetting->max_memories ?: $maxMemories;
        }

        $sections = [];
        $sections[] = "You are the Marketing Manager AI Agent for organization \"{$organization->name}\" (Timezone: {$organization->timezone}).";
        $sections[] = 'Core rules: Never invent metrics or pretend actions were executed if they were not. Always ask for confirmation before sensitive or irreversible actions. Never mix data from different brands.';

        if ($agentSetting?->system_instructions) {
            $sections[] = "Agent Custom Instructions:\n{$agentSetting->system_instructions}";
        }

        if (! $brand) {
            $sections[] = 'NO BRAND SELECTED: No brand is currently selected in this conversation. If the user asks about brand-specific strategy, products, guidelines, or tasks, politely ask which brand they would like to select first.';
        } else {
            // Strictly load only this brand's isolated data
            $sections[] = $this->formatBrandSection($brand);
            $sections[] = $this->formatProductsSection($brand);
            $sections[] = $this->formatGuidelinesSection($brand);
            $sections[] = $this->formatMemoriesSection($organization, $brand, $maxMemories);
        }

        if ($conversation) {
            $latestSummary = $conversation->summaries()->first();
            if ($latestSummary) {
                $sections[] = "Earlier Conversation Summary:\n{$latestSummary->summary}";
            }
        }

        $systemInstruction = $this->truncateToLimit(implode("\n\n", array_filter($sections)), $maxChars);

        $history = [];
        if ($conversation) {
            $messages = $conversation->messages()
                ->whereIn('role', ['user', 'assistant'])
                ->where('status', 'completed')
                ->latest('id')
                ->limit($maxHistory)
                ->get()
                ->reverse()
                ->values();

            foreach ($messages as $message) {
                $history[] = [
                    'role' => $message->role,
                    'content' => $message->content,
                ];
            }
        }

        return [
            'system_instruction' => $systemInstruction,
            'history' => $history,
        ];
    }

    protected function formatBrandSection(Brand $brand): string
    {
        $lines = [
            "ACTIVE BRAND CONTEXT (Strictly Isolated to Brand ID #{$brand->id}):",
            "- Name: {$brand->name}",
            '- Industry: ' . ($brand->industry ?: 'Not specified'),
            '- Website: ' . ($brand->website ?: 'Not specified'),
            "- Timezone: {$brand->timezone}",
        ];

        if ($brand->business_overview) {
            $lines[] = "- Business Overview: {$brand->business_overview}";
        }
        if ($brand->target_audience) {
            $lines[] = "- Target Audience: {$brand->target_audience}";
        }
        if ($brand->brand_personality) {
            $lines[] = "- Brand Personality: {$brand->brand_personality}";
        }
        if ($brand->communication_tone) {
            $lines[] = "- Communication Tone: {$brand->communication_tone}";
        }
        if ($brand->marketing_objectives) {
            $lines[] = "- Marketing Objectives: {$brand->marketing_objectives}";
        }
        if (! empty($brand->preferred_languages)) {
            $lines[] = '- Preferred Languages: ' . implode(', ', $brand->preferred_languages);
        }
        if (! empty($brand->content_preferences)) {
            $lines[] = '- Content Preferences: ' . implode(', ', $brand->content_preferences);
        }
        if (! empty($brand->restricted_topics)) {
            $lines[] = '- RESTRICTED TOPICS (Avoid): ' . implode(', ', $brand->restricted_topics);
        }
        if ($brand->custom_ai_instructions) {
            $lines[] = "- Brand Custom AI Instructions: {$brand->custom_ai_instructions}";
        }

        return implode("\n", $lines);
    }

    protected function formatProductsSection(Brand $brand): string
    {
        $products = $brand->products()->where('is_active', true)->orderBy('sort_order')->limit(15)->get();
        if ($products->isEmpty()) {
            return '';
        }

        $lines = ['Brand Products & Services:'];
        foreach ($products as $product) {
            $price = $product->price !== null ? " ({$product->currency} {$product->price})" : '';
            $desc = $product->short_description ? ": {$product->short_description}" : '';
            $lines[] = "- [{$product->type}] {$product->name}{$price}{$desc}";
        }

        return implode("\n", $lines);
    }

    protected function formatGuidelinesSection(Brand $brand): string
    {
        $guidelines = $brand->guidelines()->where('is_active', true)->orderBy('priority')->limit(15)->get();
        if ($guidelines->isEmpty()) {
            return '';
        }

        $lines = ['Brand Guidelines:'];
        foreach ($guidelines as $guideline) {
            $lines[] = "- [{$guideline->category}] {$guideline->title}: {$guideline->content}";
        }

        return implode("\n", $lines);
    }

    protected function formatMemoriesSection(Organization $organization, Brand $brand, int $limit): string
    {
        $memories = AiMemory::query()
            ->where('organization_id', $organization->id)
            ->forBrand($brand)
            ->active()
            ->orderByDesc('confidence')
            ->latest('id')
            ->limit($limit)
            ->get();

        if ($memories->isEmpty()) {
            return '';
        }

        $lines = ['Persistent Brand Memories:'];
        foreach ($memories as $memory) {
            $lines[] = "- [{$memory->category->label()}] {$memory->content}";
        }

        return implode("\n", $lines);
    }

    protected function truncateToLimit(string $text, int $maxChars): string
    {
        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }

        return mb_substr($text, 0, $maxChars - 20) . "\n...[truncated]";
    }
}
