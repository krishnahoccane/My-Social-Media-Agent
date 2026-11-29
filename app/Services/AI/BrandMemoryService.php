<?php

namespace App\Services\AI;

use App\Enums\AiMemoryCategory;
use App\Models\AiConversation;
use App\Models\AiMemory;
use App\Models\Brand;
use App\Models\User;
use InvalidArgumentException;

class BrandMemoryService
{
    /**
     * @param  array{category: string|AiMemoryCategory, content: string, confidence?: float, is_active?: bool}  $data
     */
    public function store(
        Brand $brand,
        array $data,
        ?User $actor = null,
        ?AiConversation $sourceConversation = null
    ): AiMemory {
        $content = trim((string) ($data['content'] ?? ''));
        if (mb_strlen($content) < 5) {
            throw new InvalidArgumentException('Memory content must be at least 5 characters.');
        }

        $category = $data['category'] instanceof AiMemoryCategory
            ? $data['category']
            : AiMemoryCategory::from((string) $data['category']);

        return AiMemory::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'source_conversation_id' => $sourceConversation?->id,
            'created_by_user_id' => $actor?->id,
            'category' => $category->value,
            'content' => $content,
            'confidence' => $data['confidence'] ?? 0.90,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array{category?: string|AiMemoryCategory, content?: string, confidence?: float, is_active?: bool}  $data
     */
    public function update(AiMemory $memory, array $data): AiMemory
    {
        $payload = [];

        if (isset($data['category'])) {
            $payload['category'] = $data['category'] instanceof AiMemoryCategory
                ? $data['category']->value
                : AiMemoryCategory::from((string) $data['category'])->value;
        }

        if (isset($data['content'])) {
            $content = trim((string) $data['content']);
            if (mb_strlen($content) < 5) {
                throw new InvalidArgumentException('Memory content must be at least 5 characters.');
            }
            $payload['content'] = $content;
        }

        if (isset($data['confidence'])) {
            $payload['confidence'] = $data['confidence'];
        }

        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        $memory->update($payload);

        return $memory->refresh();
    }

    public function delete(AiMemory $memory): void
    {
        $memory->delete();
    }
}
