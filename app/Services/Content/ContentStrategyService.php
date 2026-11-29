<?php

namespace App\Services\Content;

use App\Enums\ContentObjective;
use App\Models\Brand;
use App\Models\BrandContentStrategy;
use App\Models\ContentPillar;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use InvalidArgumentException;

class ContentStrategyService
{
    public function __construct(
        protected ActivityLogger $activityLogger
    ) {}

    public function getOrCreateStrategy(Brand $brand): BrandContentStrategy
    {
        return BrandContentStrategy::firstOrCreate(
            ['brand_id' => $brand->id],
            [
                'organization_id' => $brand->organization_id,
                'positioning' => $brand->business_overview,
                'primary_objectives' => $brand->marketing_objectives ? [$brand->marketing_objectives] : [],
                'communication_style' => $brand->communication_tone,
                'use_percentage_allocation' => true,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStrategy(Brand $brand, array $data, ?User $actor = null): BrandContentStrategy
    {
        $strategy = $this->getOrCreateStrategy($brand);

        $strategy->update([
            'positioning' => $data['positioning'] ?? $strategy->positioning,
            'primary_objectives' => $data['primary_objectives'] ?? $strategy->primary_objectives,
            'secondary_objectives' => $data['secondary_objectives'] ?? $strategy->secondary_objectives,
            'audience_segments' => $data['audience_segments'] ?? $strategy->audience_segments,
            'communication_style' => $data['communication_style'] ?? $strategy->communication_style,
            'marketing_channels' => $data['marketing_channels'] ?? $strategy->marketing_channels,
            'competitor_positioning' => $data['competitor_positioning'] ?? $strategy->competitor_positioning,
            'content_frequency' => $data['content_frequency'] ?? $strategy->content_frequency,
            'platform_priorities' => $data['platform_priorities'] ?? $strategy->platform_priorities,
            'use_percentage_allocation' => $data['use_percentage_allocation'] ?? $strategy->use_percentage_allocation,
            'updated_by_user_id' => $actor?->id,
        ]);

        $this->activityLogger->log(
            $brand->organization_id,
            'content.strategy_updated',
            "Updated content strategy for {$brand->name}.",
            $actor,
            $brand,
            $strategy
        );

        return $strategy->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertPillar(Brand $brand, array $data, ?ContentPillar $pillar = null, ?User $actor = null): ContentPillar
    {
        if ($pillar && $pillar->brand_id !== $brand->id) {
            throw new InvalidArgumentException('Content pillar does not belong to this brand.');
        }

        $rawObjective = $data['objective'] ?? ContentObjective::BrandAwareness;
        $objective = $rawObjective instanceof ContentObjective
            ? $rawObjective
            : ContentObjective::from((string) $rawObjective);

        $payload = [
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'objective' => $objective->value,
            'target_audience' => $data['target_audience'] ?? null,
            'preferred_platforms' => $data['preferred_platforms'] ?? [],
            'recommended_formats' => $data['recommended_formats'] ?? [],
            'target_percentage' => (int) ($data['target_percentage'] ?? 0),
            'priority' => (int) ($data['priority'] ?? 10),
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($pillar) {
            $pillar->update($payload);
            $result = $pillar->refresh();
        } else {
            $result = ContentPillar::create($payload);
        }

        $this->activityLogger->log(
            $brand->organization_id,
            'content.pillar_saved',
            "Saved content pillar \"{$result->name}\" for {$brand->name}.",
            $actor,
            $brand,
            $result
        );

        return $result;
    }

    /**
     * @return array{total: int, is_valid: bool}
     */
    public function validatePillarAllocations(Brand $brand): array
    {
        $strategy = $this->getOrCreateStrategy($brand);
        $total = (int) ContentPillar::forBrand($brand)->where('is_active', true)->sum('target_percentage');

        if (! $strategy->use_percentage_allocation) {
            return ['total' => $total, 'is_valid' => true];
        }

        return [
            'total' => $total,
            'is_valid' => $total === 100,
        ];
    }
}
