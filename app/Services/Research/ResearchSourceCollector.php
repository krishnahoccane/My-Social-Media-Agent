<?php

namespace App\Services\Research;

use App\Models\Brand;
use App\Models\ResearchSource;
use App\Models\ResearchTask;

class ResearchSourceCollector
{
    public function __construct(
        protected ResearchSourceValidator $validator
    ) {}

    /**
     * @param  list<array<string, mixed>>  $rawSources
     * @return list<ResearchSource>
     */
    public function collect(Brand $brand, ResearchTask $task, array $rawSources): array
    {
        $collected = [];
        $seenHashes = [];

        foreach ($rawSources as $item) {
            $url = (string) ($item['url'] ?? '');
            if ($url === '' || ! $this->validator->isSafePublicUrl($url)) {
                continue;
            }

            $canonical = $this->validator->canonicalizeUrl($url);
            $hash = hash('sha256', $canonical);

            if (isset($seenHashes[$hash])) {
                continue;
            }
            $seenHashes[$hash] = true;

            $domain = (string) (parse_url($canonical, PHP_URL_HOST) ?: 'unknown');
            $publishedAt = ! empty($item['published_at']) ? date('Y-m-d H:i:s', strtotime((string) $item['published_at'])) : null;

            $collected[] = ResearchSource::create([
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'research_task_id' => $task->id,
                'title' => mb_substr((string) ($item['title'] ?? 'Untitled Source'), 0, 250),
                'canonical_url' => mb_substr($canonical, 0, 1000),
                'url_hash' => $hash,
                'domain' => mb_substr($domain, 0, 255),
                'source_type' => (string) ($item['source_type'] ?? 'web'),
                'publisher' => isset($item['publisher']) ? mb_substr((string) $item['publisher'], 0, 255) : $domain,
                'published_at' => $publishedAt,
                'retrieved_at' => now(),
                'excerpt' => isset($item['snippet']) ? mb_substr((string) $item['snippet'], 0, 1000) : null,
                'verification_status' => $this->validator->determineVerificationStatus($item),
                'metadata' => $item['metadata'] ?? null,
            ]);
        }

        $task->update(['source_count' => count($collected)]);

        return $collected;
    }
}
